# Tunacan  
Cardpost BBS for [Tunaground](http://tunaground.net).  

## Requirements
* PHP 8.4+ (pdo_mysql, mbstring, fileinfo, gd)
* MySQL 8 / MariaDB 10.6+

## Quick start  
<pre><code>git clone https://github.com/tunarider/cardpost.git
cd cardpost
composer install --no-dev
mysql cardpost < asset/schema/cardpost.sql
cp config/profile.empty.php config/profile.php   # DB credentials, site.name, site.default.bbs</code></pre>

The front-end script (`public/js/cardpost.js`) is plain JavaScript; no Node.js build step is needed.
`public/image/` and `logs/` must be writable by the PHP user.  

### Apache HTTPD  
<pre><code>DocumentRoot "/var/www/html/cardpost/public/"
FallbackResource /index.php</code></pre>  

### Nginx  
<pre><code>server {
    root /var/www/html/cardpost/public;
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
}</code></pre>

## License  
The MIT License (MIT)

Copyright (c) 2018 Tunarider

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.