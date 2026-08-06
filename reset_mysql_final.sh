#!/bin/bash

echo "=== RESETANDO SENHA DO MYSQL ==="
echo ""

# Parar MySQL
echo "1. Parando MySQL..."
sudo systemctl stop mysql 2>/dev/null || sudo service mysql stop

# Matar processos
sudo killall mysqld 2>/dev/null
sudo killall mysqld_safe 2>/dev/null

# Iniciar sem senha
echo "2. Iniciando em modo seguro..."
sudo mysqld_safe --skip-grant-tables --skip-networking --user=mysql &
sleep 5

# Resetar senha
echo "3. Resetando senha..."
mysql -u root << 'MYSQL_EOF'
FLUSH PRIVILEGES;
ALTER USER 'root'@'localhost' IDENTIFIED BY 'admin123';
FLUSH PRIVILEGES;
EXIT;
MYSQL_EOF

# Parar modo seguro
echo "4. Parando modo seguro..."
sudo killall mysqld_safe 2>/dev/null
sudo killall mysqld 2>/dev/null
sleep 2

# Iniciar normal
echo "5. Iniciando MySQL normalmente..."
sudo systemctl start mysql 2>/dev/null || sudo service mysql start

echo ""
echo "✅ Senha resetada para: admin123"
echo ""
echo "Testando conexão..."
mysql -u root -padmin123 -e "SELECT '✅ MySQL funcionando!' as Status;"

if [ $? -eq 0 ]; then
    echo ""
    echo "🎉 Sucesso! Agora importe o banco:"
    echo "mysql -u root -padmin123 < database.sql"
else
    echo "❌ Ainda não funcionou. Vamos tentar método alternativo..."
    echo ""
    echo "Execute manualmente:"
    echo "sudo mysqld_safe --skip-grant-tables &"
    echo "mysql -u root"
    echo "Depois execute: ALTER USER 'root'@'localhost' IDENTIFIED BY 'admin123';"
fi
