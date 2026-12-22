#!/bin/sh
# Banco separado para os testes: eles nunca tocam nos dados do CRM.
mysql -uroot -p"$MYSQL_ROOT_PASSWORD" <<SQL
CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE}_teste\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}_teste\`.* TO '${MYSQL_USER}'@'%';
SQL
