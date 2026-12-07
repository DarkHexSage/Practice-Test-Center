#!/bin/bash
# Builds a fresh /challenge tree. Runs as the unprivileged 'candidate' user every time the
# terminal container starts, so `docker compose restart terminal` resets the exam.
set -euo pipefail

C=/challenge
# Wipe whatever the previous candidate left behind (the volume itself stays mounted)
find "$C" -mindepth 1 -delete 2>/dev/null || true

# ---------- CHALLENGE 1: needle in a haystack ----------
mkdir -p "$C/needle"
for i in $(seq 0 9); do
    for j in $(seq 1 100); do
        echo "This is garbage text for file $i$j.txt" > "$C/needle/$i$j.txt"
    done
done

mkdir -p "$C/haystack"
for i in $(seq 1 100); do
    mkdir -p "$C/haystack/dir$i"
done

# The flag, buried deep
mkdir -p "$C/haystack/dir1/dir2/dir3/dir4/dir5/dir6/dir7/dir8/dir9/dir10"
echo "flag1{u_made_it}" > "$C/haystack/dir1/dir2/dir3/dir4/dir5/dir6/dir7/dir8/dir9/dir10/flag1.txt"

# Where the candidate must write it
: > "$C/flag1.txt"

# ---------- CHALLENGE 2: compress the big file ----------
# 1,000,000 identical lines = 118 MB. Deterministic content: the verifier knows its SHA-256.
# (The original used 10M lines / 1.2 GB; this keeps the same lesson - only LZMA (xz/7z)
#  gets it under the 30 KB limit - at a tenth of the size.)
# ('|| true' because `yes` is ended by SIGPIPE when head stops reading, which pipefail would treat as an error)
{ yes "This is a large ASCII text file. It contains a lot of text to compress. It can be easily compressed to free up space." || true; } \
    | head -n 1000000 > "$C/haystack/dir$(shuf -i 1-100 -n 1)/bigfile.txt"

# ---------- CHALLENGE 3: concatenate ----------
mkdir -p "$C/conc"
for i in $(seq 1 17); do
    echo "CON\\CA\\TE \\NA\\TE $i" > "$C/conc/file$i.txt"
done

# ---------- CHALLENGE 4: how many ----------
mkdir -p "$C/howmany"
for i in $(seq 1 1111); do
    : > "$C/howmany/file$i.txt"
done

echo "[setup] challenges ready in $C"
