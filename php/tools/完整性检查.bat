@echo off
chcp 65001 >nul
rem 网站文件完整性校验（双击运行 = check；也可拖入参数 init）
rem 需要本机已安装 PHP 并加入 PATH；否则把下面的 PHP_BIN 改成 php.exe 的完整路径。
pushd "%~dp0..\.." >nul

set "PHP_BIN=php"

if "%~1"=="" (
    "%PHP_BIN%" php\tools\integrity.php check
) else (
    "%PHP_BIN%" php\tools\integrity.php %*
)

echo.
pause
popd >nul
