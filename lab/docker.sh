# Shared commands for Docker Desktop on macOS and the Defiant lab on Linux.
wp_lab_host=$(uname -s)

wp_lab_docker() {
    if [ "$wp_lab_host" = Darwin ]; then
        docker "$@"
    else
        sudo -n docker "$@"
    fi
}

wp_lab_compose() {
    if [ "$wp_lab_host" = Darwin ]; then
        docker compose "$@"
    else
        sudo -n docker-compose "$@"
    fi
}
