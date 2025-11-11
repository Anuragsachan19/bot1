# Enable rewrite rules
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]

# Protect sensitive files
<FilesMatch "(composer\.json|Dockerfile|docker-compose\.yml|users\.json|error\.log)">
    Order allow,deny
    Deny from all
</FilesMatch>

# Headers
Header set Access-Control-Allow-Origin "*"
Header set X-Content-Type-Options "nosniff"
