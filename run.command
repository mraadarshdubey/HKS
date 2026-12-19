#!/bin/bash
# Double-click to run HKS-React from the pendrive
cd "$(dirname "$0")" || exit 1
export COPYFILE_DISABLE=1
[ -d node_modules ] || npm install --no-audit --no-fund
npm run dev -- --host
