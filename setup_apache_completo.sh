#!/bin/bash

echo "=================================================="
echo "   CONFIGURANDO SISTEMA NO APACHE"
echo "=================================================="

# 1. Copiar arquivos
echo "1. Copiando sistema para o Apache..."
sudo cp -r ~/biblioteca /var/www/html/

# 2. Ajustar permissões
echo "2. Ajustando permissões..."
sudo chown -R www-data:www-data /var/www/html/biblioteca
sudo chmod -R 755 /var/www/html/biblioteca
sudo chmod -R 777 /var/www/html/biblioteca/assets/uploads/
sudo chmod -R 777 /var/www/html/biblioteca/backups/

# 3. Atualizar config.php
echo "3. Atualizando configuração..."
sudo sed -i "s|define('SITE_URL', '.*');|define('SITE_URL', 'http://localhost/biblioteca/');|" /var/www/html/biblioteca/includes/config.php
sudo sed -i "s|define('DB_PASS', '.*');|define('DB_PASS', 'admin123');|" /var/www/html/biblioteca/includes/config.php

# 4. Criar arquivo .htaccess se não existir
if [ ! -f /var/www/html/biblioteca/.htaccess ]; then
    sudo cp ~/biblioteca/.htaccess /var/www/html/biblioteca/
fi

# 5. Verificar Apache
echo "4. Verificando Apache..."
sudo systemctl status apache2 --no-pager

# 6. Habilitar mod_rewrite
echo "5. Habilitando mod_rewrite..."
sudo a2enmod rewrite

# 7. Criar virtual host (opcional)
echo "6. Criando virtual host..."
sudo cat > /etc/apache2/sites-available/biblioteca.conf << 'VHOST'
<VirtualHost *:80>
    ServerAdmin admin@localhost
    DocumentRoot /var/www/html/biblioteca
    ServerName localhost
    
    <Directory /var/www/html/biblioteca>
        Options Indexes FollowSymLinks MultiViews
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
VHOST

# 8. Habilitar site
echo "7. Habilitando site..."
sudo a2ensite biblioteca.conf

# 9. Testar configuração
echo "8. Testando configuração..."
sudo apache2ctl configtest

# 10. Reiniciar Apache
echo "9. Reiniciando Apache..."
sudo systemctl restart apache2

echo ""
echo "=================================================="
echo "✅ SISTEMA CONFIGURADO COM SUCESSO!"
echo "=================================================="
echo ""
echo "🔗 Acesse: http://localhost/biblioteca/"
echo "📧 Email: admin@biblioteca.com"
echo "🔑 Senha: admin123"
echo ""
echo "Teste rápido:"
echo "http://localhost/biblioteca/teste.php"
echo ""
echo "=================================================="

# Criar arquivo de teste
echo "<?php phpinfo(); ?>" | sudo tee /var/www/html/biblioteca/info.php > /dev/null

echo "💡 Dica: Crie um arquivo info.php para testar o PHP"
echo "   http://localhost/biblioteca/info.php"
