<?php

require '/var/www/html/wp-load.php';

class Nupress_Query_Probe extends WP_Term_Query {
	public function search_clause( string $search ): string {
		return $this->get_search_sql( $search );
	}
}

$database = new class() {
	public function esc_like( $search ) {
		return 'injected-' . $search;
	}

	public function prepare( $query, ...$arguments ) {
		return vsprintf( $query, $arguments );
	}
};

$query = new Nupress_Query_Probe( '', static function & () use ( &$database ) {
	return $database;
} );

if ( '((t.name LIKE %injected-example%) OR (t.slug LIKE %injected-example%))' !== $query->search_clause( 'example' ) ) {
	throw new RuntimeException( 'The term query ignored the injected database.' );
}

echo "PASS the term query uses the injected database.\n";
