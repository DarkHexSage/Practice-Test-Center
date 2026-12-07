FROM ubuntu:24.04

# ttyd = maintained web terminal (replaces the unmaintained Shell In A Box .deb)
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
        ttyd bash-completion ca-certificates \
        p7zip-full xz-utils bzip2 gzip zip unzip tar \
        file tree less nano vim-tiny procps findutils coreutils \
 && rm -rf /var/lib/apt/lists/*

# Unprivileged exam user (no sudo, no password). Ubuntu ships a uid-1000 'ubuntu' user: remove it.
RUN userdel -r ubuntu 2>/dev/null || true \
 && useradd -m -u 1000 -s /bin/bash candidate \
 && mkdir -p /challenge && chown candidate:candidate /challenge \
 && printf '%s\n' \
      'export PS1="\[\e[1;32m\]candidate@testcenter\[\e[0m\]:\[\e[1;34m\]\w\[\e[0m\]\$ "' \
      'export HISTFILE=/tmp/.bash_history' \
      'cd /challenge 2>/dev/null || true' \
      'echo "Welcome to the Linux Test Center. Your files are in /challenge."' \
      > /etc/profile.d/testcenter.sh

COPY --chmod=0755 setup-challenges.sh entrypoint.sh /usr/local/bin/

USER candidate
WORKDIR /home/candidate
EXPOSE 7681
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
