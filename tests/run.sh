# Starts MariaDB and Apache inside the test container, then checks the site
mkdir -p /run/mysqld /run/apache2; chown mysql /run/mysqld; mariadb-install-db --user=mysql --datadir=/d --auth-root-authentication-method=normal >/dev/null 2>&1
mariadbd --user=mysql --datadir=/d --skip-networking=0 --bind-address=127.0.0.1 >/tmp/db.log 2>&1 & for i in $(seq 40); do mariadb -e 'select 1' >/dev/null 2>&1 && break; sleep .5; done
mariadb < /r/database/bus_system.sql && echo "database imported"
rm -rf /var/www/localhost/htdocs; cp -r /r /var/www/localhost/htdocs; rm -rf /var/www/localhost/htdocs/.git; chown -R apache /var/www/localhost/htdocs
sed -i 's/AllowOverride None/AllowOverride All/;s/^#\(LoadModule rewrite\)/\1/;s/^#ServerName.*/ServerName localhost/' /etc/apache2/httpd.conf; sed -i 's/^#*\(LoadModule \(expires\|deflate\)\)/\1/' /etc/apache2/httpd.conf
sed -i 's/^display_errors.*/display_errors = Off/;s/^;*error_log = .*/error_log = \/tmp\/php.log/;s/^log_errors.*/log_errors = On/;s/^output_buffering.*/output_buffering = Off/' /etc/php83/php.ini
httpd -k start; sleep 1; python3 /r/tests/test_site.py; RESULT=$?; echo "--- php errors"; sort /tmp/php.log 2>/dev/null | sed 's/^\[[^]]*\] //' | sort | uniq -c | head -20; tail -5 /var/log/apache2/error.log
exit $RESULT
