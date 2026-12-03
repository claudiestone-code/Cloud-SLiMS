#!/bin/sh

# Write environment variables to env.php
cat <<EOF >/var/www/html/config/env.php
<?php
\$env = "${ENV}";
\$conditional_environment = "${ENV}";
\$based_on_ip = false;
\$range_ip = [''];
if (\$based_on_ip) {
    if (array_key_exists('HTTP_X_FORWARDED_FOR', \$_SERVER) && in_array(\$_SERVER['HTTP_X_FORWARDED_FOR'], \$range_ip)) {
        \$env = \$conditional_environment;
    } else if (in_array(\$_SERVER['REMOTE_ADDR'], \$range_ip)) {
        \$env = \$conditional_environment;
    }   
}
EOF

echo "PHP configuration file created: /var/www/html/config/env.php"
cat /var/www/html/config/env.php

# Write environment variables to database.php
# Values are exported with var_export() so quotes or other special
# characters in e.g. the password cannot break (or inject into) the PHP file.
php -r '
$config = [
    "default_profile" => "SLiMS",
    "proxy" => false,
    "nodes" => [
        "SLiMS" => [
            "host" => (string)getenv("DB_HOST"),
            "database" => (string)getenv("DB_NAME"),
            "port" => (string)getenv("DB_PORT"),
            "username" => (string)getenv("DB_USER"),
            "password" => (string)getenv("DB_PASS"),
            "options" => ["storage_engine" => "MyISAM"],
        ],
    ],
];
file_put_contents("/var/www/html/config/database.php", "<?php\nreturn " . var_export($config, true) . ";\n");
'
chown root:www-data /var/www/html/config/database.php
chmod 640 /var/www/html/config/database.php

# Never print database.php: it contains the database password.
echo "PHP configuration file created: /var/www/html/config/database.php"

# Wait for database to be ready
echo "Waiting for database to be ready..."
until php -r "
\$conn = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASS'), getenv('DB_NAME'), (int)getenv('DB_PORT'));
exit(\$conn->connect_error ? 1 : 0);
" 2>/dev/null; do
    echo "  Database not ready, retrying in 2s..."
    sleep 2
done
echo "Database is ready."

# Randomize admin password on first startup only
INIT_FLAG="/var/www/html/files/.admin_initialized"
if [ ! -f "$INIT_FLAG" ]; then
    if ! ADMIN_PASS=$(openssl rand -hex 16) || [ -z "$ADMIN_PASS" ]; then
        echo "Could not generate the initial administrator password." >&2
        exit 1
    fi
    install -d -m 0700 /run/slims || exit 1
    ADMIN_PASSWORD_TMP=$(mktemp /run/slims/admin-password.XXXXXX) || exit 1
    if ! printf '%s\n' "$ADMIN_PASS" > "$ADMIN_PASSWORD_TMP"; then
        rm -f "$ADMIN_PASSWORD_TMP"
        exit 1
    fi
    export ADMIN_PASS
    if ! ADMIN_HASH=$(php -r "echo password_hash(getenv('ADMIN_PASS'), PASSWORD_BCRYPT);") || [ -z "$ADMIN_HASH" ]; then
        rm -f "$ADMIN_PASSWORD_TMP"
        exit 1
    fi
    export ADMIN_HASH
    unset ADMIN_PASS

    if ! php -r "
\$conn = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASS'), getenv('DB_NAME'), (int)getenv('DB_PORT'));
if (\$conn->connect_error) {
    echo 'DB connection failed: ' . \$conn->connect_error . PHP_EOL;
    exit(1);
}
\$stmt = \$conn->prepare('UPDATE user SET passwd=? WHERE username=?');
\$hash = getenv('ADMIN_HASH');
\$user = 'admin';
\$stmt->bind_param('ss', \$hash, \$user);
\$stmt->execute();
if (\$stmt->affected_rows > 0) {
    echo 'Admin password updated successfully.' . PHP_EOL;
} else {
    fwrite(STDERR, 'Admin user not found or password unchanged.' . PHP_EOL);
    exit(1);
}
\$stmt->close();
\$conn->close();
"; then
        rm -f "$ADMIN_PASSWORD_TMP"
        exit 1
    fi
    unset ADMIN_HASH

    mv "$ADMIN_PASSWORD_TMP" /run/slims/initial-admin-password || exit 1
    touch "$INIT_FLAG" || exit 1
    echo "Initial admin password is in /run/slims/initial-admin-password (root only). Change it after signing in."
else
    echo "Admin password already initialized, skipping."
fi

# Block direct web access to database backups. files/ is a volume, so an
# existing volume would not receive the .htaccess shipped in the image.
mkdir -p /var/www/html/files/backup
printf 'Require all denied\n' > /var/www/html/files/backup/.htaccess
chown -R www-data:www-data /var/www/html/files/backup

# Start the PHP application
exec "$@"
