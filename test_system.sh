#!/bin/bash

# Cores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

echo -e "${BLUE}==================================================${NC}"
echo -e "${BLUE}    TESTE DO SISTEMA DE BIBLIOTECA${NC}"
echo -e "${BLUE}==================================================${NC}"
echo ""

# Função para testar se arquivo existe
test_file() {
    if [ -f "$1" ]; then
        echo -e "${GREEN}✓${NC} $1 existe"
        return 0
    else
        echo -e "${RED}✗${NC} $1 não encontrado"
        return 1
    fi
}

# Função para testar se pasta existe
test_dir() {
    if [ -d "$1" ]; then
        echo -e "${GREEN}✓${NC} $1 existe"
        return 0
    else
        echo -e "${RED}✗${NC} $1 não encontrado"
        return 1
    fi
}

# Função para testar permissões
test_permission() {
    if [ -r "$1" ] && [ -w "$1" ]; then
        echo -e "${GREEN}✓${NC} $1 tem permissões de leitura/escrita"
        return 0
    else
        echo -e "${RED}✗${NC} $1 sem permissões adequadas"
        return 1
    fi
}

# Contador de erros
ERRORS=0
PASSED=0

echo -e "${YELLOW}1. TESTANDO ESTRUTURA DE PASTAS${NC}"
echo "----------------------------------------"

# Testar pastas principais
test_dir "assets" && ((PASSED++)) || ((ERRORS++))
test_dir "assets/css" && ((PASSED++)) || ((ERRORS++))
test_dir "assets/js" && ((PASSED++)) || ((ERRORS++))
test_dir "assets/uploads" && ((PASSED++)) || ((ERRORS++))
test_dir "includes" && ((PASSED++)) || ((ERRORS++))
test_dir "modules" && ((PASSED++)) || ((ERRORS++))
test_dir "modules/auth" && ((PASSED++)) || ((ERRORS++))
test_dir "modules/usuarios" && ((PASSED++)) || ((ERRORS++))
test_dir "modules/recursos" && ((PASSED++)) || ((ERRORS++))
test_dir "modules/agendamentos" && ((PASSED++)) || ((ERRORS++))
test_dir "modules/admin" && ((PASSED++)) || ((ERRORS++))
test_dir "backups" && ((PASSED++)) || ((ERRORS++))

echo ""
echo -e "${YELLOW}2. TESTANDO ARQUIVOS PRINCIPAIS${NC}"
echo "----------------------------------------"

# Testar arquivos principais
test_file "index.php" && ((PASSED++)) || ((ERRORS++))
test_file ".htaccess" && ((PASSED++)) || ((ERRORS++))
test_file "database.sql" && ((PASSED++)) || ((ERRORS++))
test_file "install.sh" && ((PASSED++)) || ((ERRORS++))

echo ""
echo -e "${YELLOW}3. TESTANDO ARQUIVOS DE INCLUDE${NC}"
echo "----------------------------------------"

test_file "includes/config.php" && ((PASSED++)) || ((ERRORS++))
test_file "includes/Database.php" && ((PASSED++)) || ((ERRORS++))
test_file "includes/functions.php" && ((PASSED++)) || ((ERRORS++))
test_file "includes/auth.php" && ((PASSED++)) || ((ERRORS++))
test_file "includes/csrf.php" && ((PASSED++)) || ((ERRORS++))
test_file "includes/header.php" && ((PASSED++)) || ((ERRORS++))
test_file "includes/sidebar.php" && ((PASSED++)) || ((ERRORS++))

echo ""
echo -e "${YELLOW}4. TESTANDO MÓDULO DE AUTENTICAÇÃO${NC}"
echo "----------------------------------------"

test_file "modules/auth/login.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/auth/logout.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/auth/register.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/auth/forgot-password.php" && ((PASSED++)) || ((ERRORS++))

echo ""
echo -e "${YELLOW}5. TESTANDO MÓDULO DE USUÁRIOS${NC}"
echo "----------------------------------------"

test_file "modules/usuarios/index.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/usuarios/create.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/usuarios/edit.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/usuarios/delete.php" && ((PASSED++)) || ((ERRORS++))

echo ""
echo -e "${YELLOW}6. TESTANDO MÓDULO DE RECURSOS${NC}"
echo "----------------------------------------"

test_file "modules/recursos/index.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/recursos/create.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/recursos/edit.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/recursos/delete.php" && ((PASSED++)) || ((ERRORS++))

echo ""
echo -e "${YELLOW}7. TESTANDO MÓDULO DE AGENDAMENTOS${NC}"
echo "----------------------------------------"

test_file "modules/agendamentos/index.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/agendamentos/create.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/agendamentos/cancel.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/agendamentos/confirm.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/agendamentos/view.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/agendamentos/delete.php" && ((PASSED++)) || ((ERRORS++))

echo ""
echo -e "${YELLOW}8. TESTANDO MÓDULO DE ADMIN${NC}"
echo "----------------------------------------"

test_file "modules/admin/dashboard.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/admin/relatorios.php" && ((PASSED++)) || ((ERRORS++))
test_file "modules/admin/backup.php" && ((PASSED++)) || ((ERRORS++))

echo ""
echo -e "${YELLOW}9. TESTANDO PERMISSÕES${NC}"
echo "----------------------------------------"

test_permission "assets/uploads" && ((PASSED++)) || ((ERRORS++))
test_permission "backups" && ((PASSED++)) || ((ERRORS++))
test_permission "includes/config.php" && ((PASSED++)) || ((ERRORS++))

echo ""
echo -e "${YELLOW}10. TESTANDO CONEXÃO COM BANCO DE DADOS${NC}"
echo "----------------------------------------"

# Testar conexão MySQL
if command -v mysql &> /dev/null; then
    echo -e "${GREEN}✓${NC} MySQL instalado"
    ((PASSED++))
    
    # Tentar conectar
    if mysql -u root -e "SELECT 1" &> /dev/null; then
        echo -e "${GREEN}✓${NC} Conexão MySQL bem-sucedida"
        ((PASSED++))
        
        # Verificar se o banco existe
        if mysql -u root -e "USE biblioteca_db" &> /dev/null; then
            echo -e "${GREEN}✓${NC} Banco 'biblioteca_db' existe"
            ((PASSED++))
            
            # Verificar tabelas
            TABLES=$(mysql -u root -e "USE biblioteca_db; SHOW TABLES;" 2>/dev/null | wc -l)
            if [ $TABLES -gt 0 ]; then
                echo -e "${GREEN}✓${NC} Tabelas encontradas: $TABLES"
                ((PASSED++))
                
                # Listar tabelas
                echo -e "${BLUE}Tabelas criadas:${NC}"
                mysql -u root -e "USE biblioteca_db; SHOW TABLES;" 2>/dev/null | grep -v "Tables_in"
            else
                echo -e "${RED}✗${NC} Nenhuma tabela encontrada"
                ((ERRORS++))
            fi
        else
            echo -e "${RED}✗${NC} Banco 'biblioteca_db' não existe"
            ((ERRORS++))
        fi
    else
        echo -e "${RED}✗${NC} Não foi possível conectar ao MySQL"
        ((ERRORS++))
    fi
else
    echo -e "${RED}✗${NC} MySQL não instalado"
    ((ERRORS++))
fi

echo ""
echo -e "${YELLOW}11. TESTANDO PHP${NC}"
echo "----------------------------------------"

if command -v php &> /dev/null; then
    PHP_VERSION=$(php -v | head -n 1 | cut -d " " -f 2)
    echo -e "${GREEN}✓${NC} PHP instalado: $PHP_VERSION"
    ((PASSED++))
    
    # Verificar extensões necessárias
    if php -m | grep -q pdo_mysql; then
        echo -e "${GREEN}✓${NC} Extensão pdo_mysql instalada"
        ((PASSED++))
    else
        echo -e "${RED}✗${NC} Extensão pdo_mysql NÃO instalada"
        ((ERRORS++))
    fi
    
    if php -m | grep -q mysqli; then
        echo -e "${GREEN}✓${NC} Extensão mysqli instalada"
        ((PASSED++))
    else
        echo -e "${RED}✗${NC} Extensão mysqli NÃO instalada"
        ((ERRORS++))
    fi
    
    # Verificar sintaxe dos arquivos PHP principais
    echo -e "${BLUE}Verificando sintaxe PHP...${NC}"
    PHP_ERRORS=0
    for file in $(find . -name "*.php" -type f | head -10); do
        if php -l "$file" 2>/dev/null | grep -q "No syntax errors"; then
            echo -e "${GREEN}✓${NC} $file - OK"
        else
            echo -e "${RED}✗${NC} $file - Erro de sintaxe"
            ((PHP_ERRORS++))
        fi
    done
    if [ $PHP_ERRORS -eq 0 ]; then
        echo -e "${GREEN}✓${NC} Todos os arquivos PHP testados estão OK"
        ((PASSED++))
    else
        echo -e "${RED}✗${NC} $PHP_ERRORS arquivos com erro de sintaxe"
        ((ERRORS++))
    fi
else
    echo -e "${RED}✗${NC} PHP não instalado"
    ((ERRORS++))
fi

echo ""
echo -e "${YELLOW}12. TESTANDO CONFIGURAÇÕES${NC}"
echo "----------------------------------------"

# Verificar configurações
if grep -q "DB_HOST" includes/config.php; then
    echo -e "${GREEN}✓${NC} Configuração do banco encontrada"
    ((PASSED++))
else
    echo -e "${RED}✗${NC} Configuração do banco não encontrada"
    ((ERRORS++))
fi

if grep -q "SITE_URL" includes/config.php; then
    echo -e "${GREEN}✓${NC} Configuração da URL encontrada"
    ((PASSED++))
else
    echo -e "${RED}✗${NC} Configuração da URL não encontrada"
    ((ERRORS++))
fi

echo ""
echo -e "${YELLOW}13. TESTANDO ARQUIVOS DE ESTILO${NC}"
echo "----------------------------------------"

test_file "assets/css/style.css" && ((PASSED++)) || ((ERRORS++))
test_file "assets/js/main.js" && ((PASSED++)) || ((ERRORS++))

echo ""
echo -e "${YELLOW}14. TESTANDO PERMISSÕES DO .HTACCESS${NC}"
echo "----------------------------------------"

if [ -f ".htaccess" ]; then
    if grep -q "Options -Indexes" .htaccess; then
        echo -e "${GREEN}✓${NC} Proteção contra listagem de diretórios"
        ((PASSED++))
    fi
    if grep -q "RewriteEngine On" .htaccess; then
        echo -e "${GREEN}✓${NC} RewriteEngine ativado"
        ((PASSED++))
    fi
fi

echo ""
echo -e "${YELLOW}15. VERIFICANDO USUÁRIO ADMIN${NC}"
echo "----------------------------------------"

if mysql -u root -e "USE biblioteca_db; SELECT email FROM usuarios WHERE tipo='admin' LIMIT 1;" &> /dev/null; then
    ADMIN_EMAIL=$(mysql -u root -e "USE biblioteca_db; SELECT email FROM usuarios WHERE tipo='admin' LIMIT 1;" 2>/dev/null | tail -n 1)
    echo -e "${GREEN}✓${NC} Usuário admin encontrado: $ADMIN_EMAIL"
    ((PASSED++))
else
    echo -e "${RED}✗${NC} Nenhum usuário admin encontrado"
    ((ERRORS++))
fi

echo ""
echo -e "${BLUE}==================================================${NC}"
echo -e "${BLUE}           RESUMO DOS TESTES${NC}"
echo -e "${BLUE}==================================================${NC}"
echo -e "${GREEN}✓ PASSED: $PASSED${NC}"
echo -e "${RED}✗ ERRORS: $ERRORS${NC}"
echo ""

if [ $ERRORS -eq 0 ]; then
    echo -e "${GREEN}🎉 PARABÉNS! Todos os testes passaram!${NC}"
    echo -e "${GREEN}O sistema está pronto para uso!${NC}"
    echo ""
    echo -e "${YELLOW}Próximos passos:${NC}"
    echo "1. Ajuste as configurações em includes/config.php"
    echo "2. Acesse: http://localhost/biblioteca/"
    echo "3. Login: admin@biblioteca.com"
    echo "4. Senha: admin123"
else
    echo -e "${RED}⚠️ ATENÇÃO: $ERRORS erro(s) encontrado(s)${NC}"
    echo -e "${YELLOW}Corrija os problemas antes de continuar.${NC}"
    
    # Sugestões de correção
    echo ""
    echo -e "${YELLOW}Sugestões de correção:${NC}"
    if [ ! -d "assets/uploads" ]; then
        echo "  - Crie a pasta: mkdir -p assets/uploads/recursos"
    fi
    if [ ! -d "backups" ]; then
        echo "  - Crie a pasta: mkdir backups"
    fi
    if ! mysql -u root -e "USE biblioteca_db" &> /dev/null; then
        echo "  - Crie o banco: mysql -u root -p < database.sql"
    fi
    if ! command -v php &> /dev/null; then
        echo "  - Instale o PHP 8.x"
    fi
    if ! php -m | grep -q pdo_mysql; then
        echo "  - Instale a extensão pdo_mysql"
    fi
fi

echo ""
echo -e "${BLUE}==================================================${NC}"
