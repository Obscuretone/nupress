#!/usr/bin/env python3
"""Check compatibility that depends on a fresh PHP process or on stock WordPress."""

from pathlib import Path
import re
import subprocess
from tempfile import TemporaryDirectory

ROOT = Path(__file__).resolve().parents[1]
CANDIDATE = ROOT / "wordpress"
BASELINE = "015ae5cf2dc34bc5b1dd49edb53be7e5c3f107a8"
STOCK = ROOT / ".lab-tests/wordpress-develop/src"


def php(code, *args, data=""):
    process = subprocess.run(
        ["php", "-d", "display_errors=stderr", "-r", code, *map(str, args)],
        cwd=ROOT, input=data, text=True, capture_output=True,
    )
    if process.returncode:
        raise AssertionError(process.stderr)
    return process.stdout.strip()


def core(code, root=CANDIDATE, *args, data=""):
    setup = 'define("ABSPATH",realpath($argv[1])."/"); define("WPINC","wp-includes"); $inc=ABSPATH.WPINC."/";'
    return php(setup + code, root, *args, data=data)


def check_subclasses():
    methods = {
        "wp-admin/includes/class-language-pack-upgrader.php": ("Language_Pack_Upgrader", ["async_upgrade"]),
        "wp-admin/includes/class-wp-debug-data.php": ("WP_Debug_Data", ["debug_data"]),
        "wp-includes/blocks/class-wp-navigation-block-renderer.php": ("WP_Navigation_Block_Renderer", ["render"]),
        "wp-includes/class-wp-navigation-fallback.php": ("WP_Navigation_Fallback", ["get_fallback"]),
        "wp-includes/class-wp-duotone.php": ("WP_Duotone", ["render_duotone_support", "restore_image_outer_container"]),
        "wp-includes/class-wp-theme-json-resolver.php": (
            "WP_Theme_JSON_Resolver",
            ["get_core_data", "get_theme_data", "get_block_data", "get_user_data_from_wp_global_styles",
             "get_user_data", "get_merged_data", "get_style_variations", "resolve_theme_file_uris"],
        ),
    }
    for relative, (parent, names) in methods.items():
        baseline_path = "wp-includes/blocks/navigation.php" if relative.startswith("wp-includes/blocks/") else relative
        source = subprocess.check_output(
            ["git", "show", f"{BASELINE}:wordpress/{baseline_path}"], cwd=ROOT, text=True,
        )
        signatures = [re.search(r"public static function " + name + r"\s*\([^{}]*?\)\s*\{", source)[0] for name in names]
        overrides = "".join(signature + "return true;}" for signature in signatures)
        result = php(
            'class WP_Upgrader {} require $argv[1]; class LegacySubclass extends '
            + parent + " {" + overrides + '} echo "ok";',
            CANDIDATE / relative,
        )
        assert result == "ok", (parent, result)
    print("PASS all 14 overrides using the original WordPress class signatures")


def check_cache():
    for guarded in (True, False):
        with TemporaryDirectory(prefix="nupress-cache-") as fixture:
            declaration = '''
class WP_Object_Cache {
    public function save($value) { file_put_contents(WP_CONTENT_DIR . "/fixture.txt", $value); }
    public function read() { return file_get_contents(WP_CONTENT_DIR . "/fixture.txt"); }
}
'''
            if guarded:
                declaration = "if (!class_exists('WP_Object_Cache')) {" + declaration + "}"
            Path(fixture, "object-cache.php").write_text(
                "<?php\n" + declaration
                + "\nfunction wp_cache_init() { $GLOBALS['wp_object_cache'] = new WP_Object_Cache(); }\n"
            )
            setup = '''
define("WP_CONTENT_DIR", $argv[2]);
require $inc."load.php";
require $inc."plugin.php";
wp_start_object_cache();
if (!wp_using_ext_object_cache()) { throw new RuntimeException("Expected external cache"); }
'''
            core(setup + '$wp_object_cache->save("persisted");', CANDIDATE, fixture)
            assert core(setup + 'echo $wp_object_cache->read();', CANDIDATE, fixture) == "persisted"
    with TemporaryDirectory(prefix="nupress-cache-") as fixture:
        assert core('''
define("WP_CONTENT_DIR", $argv[2]);
require $inc."load.php";
require $inc."plugin.php";
wp_start_object_cache();
wp_cache_set("fixture", "builtin");
echo wp_cache_get("fixture");
''', CANDIDATE, fixture) == "builtin"
    print("PASS guarded and unguarded external cache selection and the built-in fallback")


def check_serialized_blocks():
    includes = '''
require $inc."class-wp-block-type-registry.php";
require $inc."class-wp-block-list.php";
require $inc."class-wp-block.php";
'''
    serialized = core(includes + '''
$paragraph = ["blockName"=>"core/paragraph","attrs"=>[],"innerHTML"=>"hello","innerBlocks"=>[],"innerContent"=>["hello"]];
$group = ["blockName"=>"core/group","attrs"=>[],"innerHTML"=>"","innerBlocks"=>[$paragraph],"innerContent"=>[null]];
echo base64_encode(serialize([new WP_Block_List([$group]), new WP_Block($group)]));
''', STOCK)
    result = core('require $inc."load.php";' + includes + '''
[$list, $group] = unserialize(base64_decode(stream_get_contents(STDIN)));
if (!$list[0] instanceof WP_Block) { throw new RuntimeException("Block was not constructed"); }
$group->refresh_parsed_block_dependents();
echo $group->inner_blocks[0]->inner_html;
''', data=serialized)
    assert result == "hello", result
    print("PASS first use of a block list and nested block serialized by WordPress 7.2")


def check_router():
    result = php('''
require "lab/src/PageRouter.php";
$router = new NuPress\\Lab\\PageRouter(file("lab/public-php-routes.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
foreach (["/wp-rss2.php","/wp-feed.php","/wp-register.php","/wp-app.php/path","/child/index.php",
          "/child/xmlrpc.php","/wp-includes/ms-files.php","/private.php","/child/wp-includes/load.php"] as $url) {
    echo $router->resolve($url)["page"] ?? "404", PHP_EOL;
}
''')
    assert result.splitlines() == [
        "index.php", "index.php", "index.php", "index.php", "index.php",
        "xmlrpc.php", "wp-includes/ms-files.php", "404", "404",
    ], result
    print("PASS legacy virtual routes, child-site entry points and private path rejection")


def check_staging():
    with TemporaryDirectory(prefix="nupress-public-") as fixture:
        app = Path(fixture, "app")
        public = Path(fixture, "public")
        public.mkdir()
        plugin = app / "wp-content/mu-plugins/fixture"
        plugin.mkdir(parents=True)
        for file in ("style.css", "private.php", ".private.css"):
            (plugin / file).write_text(file)
        (plugin / "linked.css").symlink_to(plugin / "style.css")
        manifest = Path(fixture, "routes")
        (app / "index.php").touch()
        manifest.write_text("/index.php index.php\n")
        subprocess.run(
            ["php", "lab/stage-document-root.php", app, public, manifest],
            cwd=ROOT, check=True, capture_output=True,
        )
        files = list((public / "wp-content/mu-plugins/fixture").iterdir())
        assert len(files) == 1 and files[0].read_text() == "style.css", files
    print("PASS must-use plugin assets are public while private, executable and linked files stay excluded")


if __name__ == "__main__":
    if not STOCK.is_dir():
        raise SystemExit("Run lab/test-core.sh once to obtain the pinned WordPress 7.2 test sources.")
    check_subclasses()
    check_cache()
    check_serialized_blocks()
    check_router()
    check_staging()
    assert core('''
require $inc."class-wpdb.php";
class StandaloneDB extends wpdb { public function __construct() {} }
$db = new StandaloneDB();
$db->suppress_errors();
echo json_encode($db->print_error("fixture error"));
''') == "false"
    assert core('''
require $inc."load.php";
require $inc."plugin.php";
function __($text) { return $text; }
$taxonomy = "category";
$_REQUEST["message"] = "3";
require ABSPATH."wp-admin/includes/edit-tag-messages.php";
echo $message;
''') == "Category updated."
    assert core('''
require $inc."load.php";
require $inc."plugin.php";
$wpdb = (object) ["postmeta" => "main_postmeta"];
$tenant = new class {
    public $postmeta = "tenant_postmeta";
    public function prepare($query, ...$arguments) { return vsprintf($query, $arguments); }
};
$q = new WP_Meta_Query([], static function & () use (&$tenant) { return $tenant; });
$q->parse_query_vars(["meta_key" => "fixture"]);
echo $q->get_sql("post", "tenant_posts", "ID")["join"];
''').strip() == "INNER JOIN tenant_postmeta ON ( tenant_posts.ID = tenant_postmeta.post_id )"
    response = core('''
require $inc."class-wp-page-response.php";
echo "sent";
WP_Page_Response::for_headers()->terminate_after_send()->finish("legacy-page.php");
echo "caller-trailer";
''')
    assert response == "sent", response
    print("PASS standalone wpdb, the legacy term message include, the injected metadata provider and direct-response termination")
