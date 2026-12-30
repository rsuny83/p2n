#!/usr/bin/env bash
# Puts the code that is on GitHub on the live server. Run it from Git Bash: ./deploy.sh
# The server is the host "path2nikah" in ~/.ssh/config, so that no address is in this public repository.
# Photos, the database and .env on the server are never touched by the code update.
set -euo pipefail
cd "$(dirname "$0")"

app='domains/path2nikah.co.uk/app'

git fetch --quiet origin main
if [ -n "$(git status --porcelain)" ] || [ "$(git rev-parse HEAD)" != "$(git rev-parse origin/main)" ]; then
    echo 'Stopped: commit and push to GitHub first, so that the live site is always a version from GitHub.'
    exit 1
fi

commit=$(git rev-parse HEAD)

echo 'Building CSS and JavaScript'
npm run build >/dev/null

# File names change with their content, so only new files travel. The old ones stay for pages that are still open.
echo 'Uploading new CSS and JavaScript'
ssh path2nikah "mkdir -p $app/public/build && cd $app/public/build && find . -type f" | tr -d '\r' | sort > /tmp/p2n-there
(cd public/build && find . -type f) | sort > /tmp/p2n-here
comm -23 /tmp/p2n-here /tmp/p2n-there | grep -v 'manifest.json$' > /tmp/p2n-new || true
wc -l < /tmp/p2n-new
if [ -s /tmp/p2n-new ]; then
    tar -cz -C public/build -T /tmp/p2n-new | ssh path2nikah "tar -xz -C $app/public/build"
fi

# The lists of file names wait in a folder of their own until the new code is there.
tar -cz -C public/build manifest.json fonts-manifest.json | ssh path2nikah "mkdir -p $app/public/build/next && tar -xz -C $app/public/build/next"

echo "Taking ${commit:0:7} from GitHub"
ssh path2nikah "set -e
    cd $app
    trap 'php artisan up >/dev/null' EXIT
    php artisan down --retry=30 >/dev/null
    git fetch --quiet origin main
    git merge --ff-only --quiet $commit
    php \$(readlink -f /usr/local/bin/composer2) install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress --quiet
    mv public/build/next/*.json public/build/
    if [ -s database/database.sqlite ]; then
        mkdir -p -m 700 ~/domains/path2nikah.co.uk/backups
        cp database/database.sqlite ~/domains/path2nikah.co.uk/backups/\$(date +%F-%H%M%S).sqlite
    fi
    php artisan migrate --force --no-interaction > storage/logs/last-migration.log || { cat storage/logs/last-migration.log; exit 1; }
    tail -3 storage/logs/last-migration.log
    php artisan db:seed --class=RolesAndPermissionsSeeder --force --no-interaction >/dev/null
    php artisan optimize >/dev/null
    git log --oneline -1"

curl -s -o /dev/null -m 20 -w 'Live site answers: %{http_code}\n' https://path2nikah.co.uk/
