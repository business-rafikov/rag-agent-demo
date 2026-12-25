FROM mariadb:12.3.4
# Mroonga: keyword search in Chinese and Khmer. From MariaDB's own package source.
RUN --mount=type=secret,id=proxy_ca,required=false,mode=0444 set -eux; \
    ca=""; if [ -s /run/secrets/proxy_ca ]; then ca="-o Acquire::https::CAInfo=/run/secrets/proxy_ca"; fi; \
    apt-get $ca update; \
    apt-get $ca install -y --no-install-recommends mariadb-plugin-mroonga; \
    test -f /usr/lib/mysql/plugin/ha_mroonga.so; \
    rm -rf /var/lib/apt/lists/*
COPY demo.cnf /etc/mysql/conf.d/demo.cnf
COPY init.sh /docker-entrypoint-initdb.d/10-schemas.sh
