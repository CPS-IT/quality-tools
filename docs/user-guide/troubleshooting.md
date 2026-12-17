# Troubleshooting

This guide helps you diagnose and resolve common issues with CPSIT Quality Tools.

## Common Issues

### Installation Problems

#### Composer Autoloader Not Found

**Error:**
```
Error: Composer autoloader not found. Please run 'composer install'.
```

**Causes:**
- Composer dependencies not installed
- Running from wrong directory
- Corrupted vendor directory

**Solutions:**
```bash
# Install or update dependencies
composer install

# Clear and reinstall if corrupted
rm -rf vendor composer.lock
composer install

# Verify vendor directory structure
ls -la vendor/autoload.php
```

#### Binary Not Executable

**Error:**
```
bash: vendor/bin/qt: Permission denied
```

**Solutions:**
```bash
# Make binary executable
chmod +x vendor/bin/qt

# Check current permissions
ls -la vendor/bin/qt

# Expected output: -rwxr-xr-x ... vendor/bin/qt
```

#### Wrong PHP Version

**Error:**
```
Composer detected issues in your platform:

Your Composer dependencies require a PHP version ">= 8.3.0". You are running 8.2.x.
```

**Solutions:**
```bash
# Check your PHP version
php --version

# Use specific PHP version if multiple installed
/usr/bin/php8.3 vendor/bin/qt --version
```

### Project Detection Issues

#### Project Root Not Found

**Error:**
```
Composer project root not found. Please run this command from within a Composer project directory, or set the QT_PROJECT_ROOT environment variable.
```

qt uses the nearest directory with a `composer.json`, searching upward from
the current directory, or the directory in `QT_PROJECT_ROOT`. The content of
`composer.json` is not checked. `qt --version` and `qt list` work without a
project root.

**Solutions:**
```bash
# Run from the project directory
cd /path/to/your/project
vendor/bin/qt config:show

# Or set the project root explicitly
export QT_PROJECT_ROOT=/path/to/your/project
vendor/bin/qt config:show
```

See [Project Detection](project-detection.md) for details.

### Runtime Issues

#### Command Not Found

**Error:**
```
bash: qt: command not found
```

**For Local Installation:**
```bash
# Use full path
vendor/bin/qt --version

# Or add to PATH temporarily
export PATH="$PWD/vendor/bin:$PATH"
qt --version
```

**For Global Installation:**
```bash
# Check global bin directory
composer global config bin-dir --absolute

# Add to PATH in shell profile
echo 'export PATH="$HOME/.composer/vendor/bin:$PATH"' >> ~/.bashrc
source ~/.bashrc
```

#### Memory Limit Exceeded

**Error:**
```
Fatal error: Allowed memory size of ... bytes exhausted
```

The tools run as separate processes with a memory limit calculated by qt.
Raising the memory limit of the `qt` process itself (`php -d memory_limit=...
vendor/bin/qt`) does not change the limit of the tool.

**Solutions:**
```bash
# PHPStan: set the limit explicitly
vendor/bin/qt lint:phpstan --memory-limit=2G

# Rector, PHP CS Fixer, Fractor: analyze smaller parts of the project
vendor/bin/qt lint:rector --path=packages/my_extension
```

See [Memory Calculation](optimization.md#memory-calculation) for how the limit
is calculated and which overrides exist.

#### Process Timeout

**Error:**
```
Process Error (2002): phpstan was stopped after 300 seconds, the process timeout of qt for analysis runs
```

qt stops a tool in a `lint:*` command after 300 seconds. `fix:*` commands have
no timeout, so a tool is not stopped while it writes files. The PHP setting
`max_execution_time` does not change this limit.

**Solutions:**
```bash
# Analyze smaller parts of the project
vendor/bin/qt lint:phpstan --path=packages/my_extension

# Or run the tool directly, without timeout
vendor/bin/phpstan analyse -c vendor/cpsit/quality-tools/config/phpstan.neon
```

## Debugging Techniques

### Increase Verbosity

Use verbose options for more information:

```bash
# Verbose output, e.g. configuration sources and error details
vendor/bin/qt config:show -v
vendor/bin/qt lint:phpstan -v
```

### Check System Requirements

Verify your environment meets all requirements:

```bash
# PHP version
php --version

# Required extensions
php -m | grep -E "(json|mbstring|xml)"

# Composer version
composer --version

# Available memory
php -r "echo 'Memory: ' . ini_get('memory_limit') . PHP_EOL;"
```

### Validate Project Structure

Check your TYPO3 project structure:

```bash
# Check for required files
ls -la composer.json
ls -la config/
ls -la vendor/

# Verify TYPO3 installation
ls -la vendor/typo3/

# Check composer dependencies
composer show | grep typo3
```

## Environment-Specific Issues

### Docker Containers

**Path Issues:**
```bash
# Container path might be different
docker exec container-name pwd
docker exec container-name ls -la /var/www/html/vendor/bin/qt

# Use correct internal path
docker exec container-name /var/www/html/vendor/bin/qt --version
```

**Permission Issues:**
```bash
# Fix ownership in container
docker exec container-name chown -R www-data:www-data /var/www/html/vendor/bin/qt
```

### Windows Environments

**Path Separator Issues:**
```cmd
REM Use Windows path format
set QT_PROJECT_ROOT=C:\xampp\htdocs\myproject
vendor\bin\qt --version

REM Use forward slashes in environment variables
set QT_PROJECT_ROOT=C:/xampp/htdocs/myproject
```

**Execution Policy Issues:**
```powershell
# Enable script execution in PowerShell
Set-ExecutionPolicy -ExecutionPolicy RemoteSigned -Scope CurrentUser

# Or run with full PHP path
C:\xampp\php\php.exe vendor\bin\qt --version
```

### Symlink Issues

**Symlink Not Followed:**
```bash
# Check if symlinks are properly resolved
ls -la vendor/bin/qt
readlink vendor/bin/qt

# Use realpath to resolve
realpath vendor/bin/qt
```

## Getting Help

### Information Gathering

Before seeking help, gather this information:

```bash
# System information
uname -a
php --version
composer --version

# Project information
pwd
ls -la composer.json

# Tool information
vendor/bin/qt --version
vendor/bin/qt config:show -v 2>&1 | tee config-debug.log
```

### Recovery Procedures

#### Reset to Clean State

```bash
# Clean composer installation
rm -rf vendor composer.lock
composer install

# Reset permissions
find vendor -type f -exec chmod 644 {} \;
find vendor -type d -exec chmod 755 {} \;
chmod +x vendor/bin/*
```

#### Backup and Restore

```bash
# Backup current state
cp composer.json composer.json.bak
cp composer.lock composer.lock.bak

# Restore from backup
cp composer.json.bak composer.json
cp composer.lock.bak composer.lock
composer install
```

## Performance Issues

### Slow Project Detection

**Causes:**
- Very deep directory structure
- Slow filesystem (network drives)

**Solutions:**
```bash
# Use environment variable to skip detection
export QT_PROJECT_ROOT=/path/to/project

# Run from project root to minimize traversal
cd /path/to/project
vendor/bin/qt config:show
```

### Memory Usage

**Monitor memory usage:**
```bash
# Check memory usage during execution
/usr/bin/time -v vendor/bin/qt lint:phpstan

# Or with simple monitoring
ps aux | grep php
```
