#!/bin/bash

echo "=================================================="
echo "Instalação do Sistema de Gerenciamento de Biblioteca"
echo "=================================================="
echo ""

# Verificar se o MySQL está instalado
if ! command -v mysql &> /dev/null; then
    echo "ERRO: MySQL não encontrado. Instale o MySQL primeiro."
    exit 1
fi

# Verificar se o PHP está instalado
if ! command -v php &> /dev/null; then
    echo "ERRO: PHP não encontrado. Instale o PHP 8.x primeiro."
    exit 1
fi

echo "1. Criando banco de dados..."
mysql -u root -p < database.sql

echo ""
echo "2. Configurando permissões..."
chmod -R 755 assets/uploads/
chmod -R 755 backups/

echo ""
echo "3. Criando pasta de uploads..."
mkdir -p assets/uploads/recursos
mkdir -p backups
mkdir -p vendor

echo ""
echo "4. Verificando estrutura..."
find . -type f -name "*.php" | wc -l

echo ""
echo "=================================================="
echo "INSTALAÇÃO CONCLUÍDA COM SUCESSO!"
echo "=================================================="
echo ""
echo "Acesse: http://localhost/biblioteca/"
echo "Login: admin@biblioteca.com"
echo "Senha: admin123"
echo ""
echo "OBS: Altere a senha padrão após o primeiro login!"
echo "=================================================="
