<?php
// Challenge 1: /challenge/flag1.txt must contain exactly the flag (plus newline).
// Read-only check: no shell commands, symlinks rejected (they could point anywhere).
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

const FLAG_FILE = '/challenge/flag1.txt';
const EXPECTED_MD5 = 'd02b270320a56ab0001812f158399b2e'; // md5("flag1{u_made_it}\n")

clearstatcache();
if (!is_file(FLAG_FILE) || is_link(FLAG_FILE)) {
    echo 'failure: /challenge/flag1.txt is missing (or is a symlink)';
    exit;
}
if (filesize(FLAG_FILE) > 1024) {
    echo 'failure: /challenge/flag1.txt is too big to be just the flag';
    exit;
}
echo md5_file(FLAG_FILE) === EXPECTED_MD5
    ? 'success'
    : 'failure: /challenge/flag1.txt does not contain the flag';
