FROM alpine:3.20
RUN apk add -q --no-cache apache2 php83-apache2 php83-mysqli php83-session php83-mbstring php83-openssl php83-curl php83-ctype php83-fileinfo mariadb mariadb-client python3 py3-requests
ENV TZ=EAT-3
CMD ["sh", "/r/tests/run.sh"]
