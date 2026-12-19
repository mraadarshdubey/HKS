#!/bin/bash
# Build + deploy hellokiransheth.in to Kiran's Oracle box (atomic swap, previous build kept as .old).
#   ./scripts/deploy.sh
# Requires: ~/.ssh/oracle_kiran_new.key   Box: ubuntu@130.210.94.237
set -euo pipefail
cd "$(dirname "$0")/.."

KEY=~/.ssh/oracle_kiran_new.key
BOX=ubuntu@130.210.94.237
SSH="ssh -i $KEY -o IdentitiesOnly=yes"
SITE=/var/www/hellokiransheth.in

export COPYFILE_DISABLE=1
npm run build
find dist \( -name '._*' -o -name '.DS_Store' \) -delete
tar --no-xattrs -czf /tmp/hks-dist.tgz -C dist .
scp -i "$KEY" -o IdentitiesOnly=yes /tmp/hks-dist.tgz "$BOX:/tmp/hks-dist.tgz"
$SSH "$BOX" "set -e
  sudo rm -rf $SITE.new && sudo mkdir -p $SITE.new
  sudo tar -xzf /tmp/hks-dist.tgz -C $SITE.new
  sudo find $SITE.new \( -name '._*' -o -name '.DS_Store' \) -delete
  sudo rm -rf $SITE.old
  [ -d $SITE ] && sudo mv $SITE $SITE.old
  sudo mv $SITE.new $SITE
  sudo chown -R www-data:www-data $SITE
  sudo find $SITE -type d -exec chmod 755 {} +
  sudo find $SITE -type f -exec chmod 644 {} +
  rm -f /tmp/hks-dist.tgz"
rm -f /tmp/hks-dist.tgz
echo "Deployed. Check: curl -sI https://hellokiransheth.in/ | head -1"
echo "Rollback: $SSH $BOX 'sudo rm -rf $SITE && sudo mv $SITE.old $SITE'"
