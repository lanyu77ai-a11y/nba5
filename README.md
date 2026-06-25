# 平台开发手册
## 描述
该项目为NBA5 游戏服后端，主要负责游戏主逻辑等功能。
## 部署环境
### PHP环境
PHP 版本 8.1.20
### Linux环境
Rocky Linux 8.7
开发环境: 10.21.111.83  root/adminroot
### 开发Redis: 
QUEUE: 10.21.111.83:63791 
MASTER: 10.21.111.83:63791 
CROSS: 10.21.111.83:63792
### WORKSPACE
目录: /opt/htdocs/nba5game

## SVN
### 地址
svn地址: http://10.21.110.100:18080/svn/tt5nba/server/php
### 更新代码
```bash
    nba5game_svnup
```
## 初始化
### 全量
```bash
    nba5game_init
```
### 增量
```bash
    nba5game_init/${func}
    ep: game_init index/func/activity == /usr/local/php/bin/php /opt/htdocs/nba2game/webroot/cli/index.php request_uri=/Init/index/func/activity
```
## 重启守护进程
```bash
    nba5game_daemon_reload
```


## 开服说明
### 1.redis 数据初始化
#### 1.1 静态数据初始化
```bash
/usr/local/php/bin/php /opt/htdocs/nba5game/webroot/cli/index.php request_uri=/Init

```
## 2. 重启守护进程
```bash
/usr/local/php/bin/php /opt/htdocs/nba5game/webroot/cli/index.php request_uri=/Daemon/restart
```
