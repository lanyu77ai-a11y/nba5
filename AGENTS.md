# NBA5 游戏服后端 — agents 规范

## 代码风格约束
“优先最小改动”、“不要引入新依赖”

## 项目概述

**NBA5** 是一款 NBA 主题篮球策略游戏的游戏服务器后端，使用 PHP 8.1 + Yaf 框架开发，代码量约 **1669 个 PHP 文件（13 MB）**。负责游戏主逻辑：玩家管理、战斗结算、活动系统（12+）、公会、排行榜、商城、赛季等核心玩法逻辑。通过 Redis + MySQL 持久化，gRPC 对接 Go 战斗服，WebSocket 推送实时消息。

---

## 技术栈

| 层       | 技术                                     |
| -------- | ---------------------------------------- |
| 语言     | PHP 8.1.20                               |
| 框架     | Yaf（PHP C 扩展，高性能 MVC 框架）       |
| 数据库   | MySQL 5.7+（4 库：game / static / log / cross） |
| 缓存     | Redis 6+（7 个逻辑库）                   |
| 消息队列 | Redis List（自定义 Queue 基类）          |
| RPC      | gRPC + Protobuf（对接 Go 战斗服）        |
| 通信     | WebSocket（内部 PHP → Go gateway）       |
| 第三方   | hashids/hashids ^5.0（数字混淆）         |
| 部署环境 | Rocky Linux 8.7                          |
| 开发环境 | Windows → Samba 映射 `\\10.21.111.83\lvzhaoxing\nba5\php` |

---

## 目录结构

```
php/  （1,669 个 PHP 文件，13 MB）
│
├── webroot/              (2 文件, 1 KB)  入口层
│   ├── web/index.php                      HTTP 入口，不要改这个文件
│   └── cli/index.php                      CLI 入口（守护进程/定时任务），不要改这个文件
│
├── conf/                 (6 文件, 39 KB)  全局配置
│   ├── Constant.php      (1333 B)        路径常量定义
│   ├── Application.php   (331 B)         Yaf 应用配置
│   ├── BootstrapBase.php (2198 B)        框架引导基类
│   ├── ServerConfig.php  (6304 B)        Redis / MySQL / API / RPC 地址
│   ├── StaticConfig.php  (3733 B)        平台签名、守护进程、发布版本
│   └── TableConfig.php   (25808 B)       数据库表名常量
│
├── application/          (110 文件, 833 KB)  Yaf 应用模块
│   ├── web/                                Web 模块（HTTP API，98 个 Controller）
│   │   ├── Bootstrap.php
│   │   ├── controllers/                    ~90 个控制器
│   │   └── views/                          少量调试视图，不要改这个文件
│   └── cli/                                CLI 模块（7 个 Controller）
│       ├── Bootstrap.php
│       └── controllers/
│           ├── Init.php                    服务器初始化（全量/增量）
│           ├── Daemon.php                  守护进程管理
│           ├── Cronjob.php                 定时任务
│           ├── Repair.php                  数据修复
│           ├── Seeder.php                  数据填充
│           ├── Ftpnba.php                  FTP 同步
│           └── Error.php                   错误处理
│
├── library/              (1,344 文件, 11 MB) 核心业务库
│   ├── Common/           (7 文件)          全局函数库
│   │   ├── core_function.php               C() / M() / DB() / E() 等核心函数
│   │   ├── cache_function.php              Redis 操作封装 dd_get/set/del/exc
│   │   ├── time_function.php               tt_time() 等时间函数
│   │   ├── algorithm_function.php          算法工具
│   │   ├── regex_function.php              正则工具
│   │   ├── io_function.php                 输入输出工具
│   │   └── number_char_filter_word.php     敏感词过滤
│   │
│   ├── Core/             (9 文件)          框架核心，不要改这个文件
│   │   ├── MysqlCore.php                    MySQL 连接封装（扩展 DriverPDO）
│   │   ├── SingletonCore.php                Redis 连接单例管理
│   │   ├── LogCore.php                      日志封装
│   │   ├── HashidsCore.php                  数字哈希
│   │   ├── Driver/DriverPDO.php              PDO 数据库驱动
│   │   ├── Driver/DriverFile.php             文件存储驱动
│   │   ├── Driver/DriverSession.php           Session 驱动
│   │   └── Dsty/EncUtil.php                  大事体育加密工具
│   │
│   └── Business/        (1,328 文件)      业务逻辑层
│       │
│       ├── Controller/                     控制器基类层，不要改这个文件
│       │   ├── Base.php                     基础：init、停服检测、白名单
│       │   ├── UserCommon.php               带玩家登录态验证
│       │   ├── CliCommon.php                CLI 通用基类
│       │   └── Web/
│       │       ├── Base.php                 Web 通用：autoRender=false，JSON 头
│       │       └── Api.php                  第三方 API：签名验证
│       │
│       ├── Model/        (568 文件)        业务模型层
│       │   ├── User/     (144 文件)         玩家业务逻辑（Redis + DAO）
│       │   ├── Redis/    (160 文件)         直接 Redis 操作
│       │   ├── Reload/   (115 文件)         热加载逻辑
│       │   ├── Admin/    (112 文件)         管理员后台逻辑
│       │   ├── Merge/    (8 文件)           合服逻辑
│       │   ├── NBA/      (7 文件)           NBA 数据同步
│       │   ├── Common/   (5 文件)           通用 Model
│       │   ├── Center/   (4 文件)           中心服 Model
│       │   ├── Static/   (4 文件)           静态数据 Model
│       │   ├── Platform/ (3 文件)           平台 Model
│       │   ├── Repair/   (3 文件)           修复 Model
│       │   └── base/     (3 文件)           Model 基类
│       │
│       ├── Dao/          (741 文件)         数据库访问层
│       │   ├── Game/     (304 文件)          游戏 DB（`5nba_game`）
│       │   ├── Static/   (387 文件)          静态配置 DB（`5nba_static`）
│       │   ├── Log/      (6 文件)            日志 DB（`5nba_log`）
│       │   ├── Game/Cross (8 文件)           跨服 DB
│       │   ├── Static/Cross (36 文件)        跨服静态 DB
│       │   └── Base.php                       DAO 基类
│       │
│       ├── Static/       (8 文件)          静态数据管理层
│       │   ├── Data.php                     Redis 缓存读取
│       │   ├── DbData.php                   直读 MySQL
│       │   ├── Redis.php                    静态 Redis 连接
│       │   ├── CrossData.php                跨服 Redis
│       │   ├── CrossDbData.php              跨服直读 MySQL
│       │   ├── ResetData.php                重置逻辑
│       │   ├── CrossResetData.php           跨服重置
│       │   └── NotifyData.php               变更通知
│       │
│       └── Constant/     (4 文件)          业务常量
│           ├── Param.php                    参数 ID 常量
│           ├── Status.php                   状态码常量
│           ├── HashMap.php                  资源类型/哈希描述
│           └── GiftBagType.php              礼包类型
│
├── queue/                (23 文件, 66 KB)  消息队列消费者
│   ├── QueueBase.php                       队列消费者基类
│   ├── SyncBase.php                        MySQL 同步基类
│   ├── Crontab.php                         定时任务
│   ├── Monitor.php                         队列监控
│   └── Queue*.php                          各业务 Worker
│
├── pb/                   (171 文件, 1.1 MB)  Protobuf + gRPC
│   ├── fight.proto                          战斗协议定义
│   ├── Pb/                    (15 文件)      生成的 PHP Protobuf 类
│   ├── GPBMetadata/Fight.php                Protobuf 元数据
│   └── vendor/                              gRPC 依赖
│
├── vendor/                                   Composer 依赖
│   ├── hashids/hashids                       ID 混淆
│   ├── grpc/                                 gRPC 通信库
│   ├── google/protobuf                       序列化
│   └── wxgame/                               微信小游戏加解密
│
├── simu/                 (0 文件)           模拟数据目录
├── log/                                     运行时日志
│   └── daemon/                              守护进程日志
├── doc/                                     文档
└── .agents/                                 agents 规范
```



## 代码规范：

用yafa框架并且自研功能
代码必须遵循PSR-12规范



---

## 数据库架构

### MySQL 库

| 库名          | 用途                 | 配置 key              | DAO 前缀      | 文件数 |
| ------------- | -------------------- | --------------------- | ------------- | -----: |
| `5nba_game`   | 玩家数据（主库）     | `MYSQL.DEFAULT`       | `Dao_Game_*`  | 304    |
| `5nba_static` | 静态配置数据         | `MYSQL.STATIC`        | `Dao_Static_*`| 387    |
| `5nba_log`    | 日志（战斗日志等）   | `MYSQL.LOG`           | `Dao_Log_*`   | 6      |
| `5nba_cross`  | 跨服数据             | `MYSQL.CROSS`         | `Game\Cross`  | 8      |
| `5nba_cross_static` | 跨服静态数据   | `MYSQL.STATIC_CROSS`  | `Static\Cross`| 36     |

### Redis 逻辑库

| 用途         | database | 端口   | 配置 key                |
| ------------ | -------- | ------ | ----------------------- |
| 玩家热数据   | 5        | 63791  | `REDIS.MASTER` / `SLAVES` |
| 固态持久数据 | 6        | 63791  | `REDIS.SOLID.*`         |
| 消息队列     | 5        | 63791  | `REDIS.QUEUE` + `QUEUE_NODES` |
| 跨服数据     | 10       | 63792  | `REDIS.CROSS.*`         |
| 静态数据缓存 | 4        | 63791  | `STATIC_REDIS.*`        |
| 临时数据     | 5        | 63791  | `REDIS.TMP`             |

---

## 架构模式

- **Redis 热数据层**：玩家在线操作全部走 Redis，保证响应速度
- **Queue / Sync Worker**：异步将 Redis 变更同步到 MySQL（主库 + 跨服）
- **静态数据**：从 MySQL 加载后缓存至 Redis（30 天过期），`Static_Data` 统一访问
- **战斗**：通过 gRPC 调用 Go 战斗引擎，protobuf 序列化

---

## 业务分层

```
Controller（请求处理，参数校验 + 响应组装）
    │
    ▼
Model_User_*（业务逻辑 + Redis 读写）      ─── 144 文件
    │
    ├── Model_Redis_*（直接 Redis 操作）    ─── 160 文件
    ├── Model_Reload_*（热重载数据）        ─── 115 文件
    ├── Model_Admin_*（后台管理）           ─── 112 文件
    └── Model_Static_*（静态配置查询）      ─── 4 文件
    │
    ▼
Dao_*（MySQL 持久化层）                    ─── 741 文件
    ├── Dao_Game_*       （304 文件）
    ├── Dao_Static_*     （387 文件）
    ├── Dao_Log_*        （6 文件）
    ├── Dao_Game_Cross   （8 文件）
    └── Dao_Static_Cross （36 文件）
    │
    ▼
MysqlCore / DriverPDO（底层数据库连接）
```

### Model 层分层约定

| 层               | 文件数 | 职责                                            |
| ---------------- | -----: | ----------------------------------------------- |
| `Model_User_*`   | 144    | 玩家的业务逻辑，读写 Redis + 调用 DAO            |
| `Model_Redis_*`  | 160    | 直接操作 Redis（排行榜、缓存预热、队列投递）     |
| `Model_Reload_*` | 115    | 将 Redis 数据重载到 Model 中（热更新）           |
| `Model_Admin_*`  | 112    | 运营后台逻辑  ,GM操作时会增加，一般情况下下不告诉你不需要动这个文件夹                                  |
| `Model_Merge_*`  | 8      | 合服逻辑                                         |
| `Model_Common_*` | 5      | 通用 Model（签名、OpenId 等）                    |
| `Model_Static_*` | 4      | 访问静态配置数据（只读，30 天 Redis 缓存）       |
| `Model_Repair_*` | 3      | 数据修复 / 迁移脚本                              |

---

## 编码规范

### 命名

| 元素             | 规则                    | 示例                               |
| ---------------- | ----------------------- | ---------------------------------- |
| 类名             | Yaf 下划线风格          | `Dao_Game_Player`, `Model_User_Cards` |
| 文件名           | 与类名一致              | `Dao/Game/Player.php`             |
| Controller 类名   | 直接模块名映射          | `ActivityController`, `PlayerController` |
| Model 类名       | `Model_{Module}_{Name}` | `Model_User_Activity`             |
| DAO 类名         | `Dao_{Module}_{Name}`   | `Dao_Game_PlayerActivity`         |
| 常量类           | `Constant_{Name}`       | `Constant_Param`, `Constant_Status` |
| 公共函数         | 下划线命名              | `tt_time()`, `C()`, `M()`         |
| 变量             | 驼峰                    | `$playerId`, `$trueTableName`     |
| 数据库字段       | 下划线                  | `player_id`, `create_time`        |

### 文件编码

- 必须使用 `<?php` 开头，纯 PHP 文件末尾不闭合 `?>`
- UTF-8 without BOM
- 缩进 4 空格，左大括号 `{` 另起一行

### 核心工具函数

| 函数       | 用途                  |
| ---------- | --------------------- |
| `C()`      | 读取 / 设置全局配置（点号语法 `C('REDIS.MASTER')`） |
| `M()`      | 实例化 Model（`M('User_Player')`）                   |
| `DB()`     | 获取 MySQL 连接（`DB(C('MYSQL.DEFAULT'))`）          |
| `E()`      | 抛业务异常，JSON 退出 `{"status": $code, "msg": $msg}` |
| `tt_time()`| 获取当前时间戳                                       |
| `dd_get()` | Redis GET 封装                                      |
| `dd_set()` | Redis SET 封装                                      |
| `dd_del()` | Redis DEL 封装                                      |
| `dd_exc()` | Redis 任意命令执行                                  |

---

## 配置管理

使用全局 `C()` 函数读取配置，配置在 `BootstrapBase` 中集中加载：

```php
public function _initConfig() {
    $this->addConfigFiles(array(
        CONFIG_PATH . 'TableConfig.php',
        CONFIG_PATH . 'StaticConfig.php',
        CONFIG_PATH . 'ServerConfig.php',
    ));
    foreach($this->configFiles as $file) {
        $config = include($file);
        C($config);  // 合并到全局
    }
    // REDIS 配置重命名（常驻数据共享其他节点）
    C('SOLID_REDIS', C('REDIS'));
    C('SOLID_REDIS.MASTER', C('REDIS.SOLID.MASTER'));
    C('SOLID_REDIS.SLAVES', C('REDIS.SOLID.SLAVES'));
}
```

- 读配置：`C('REDIS.MASTER.database')` — 点号语法读取嵌套数组
- 写配置：`C('MY_KEY', $value)` — 覆盖写入
- 配置文件路径：`conf/` 目录，6 个文件，共 39 KB

---

## 队列系统

基于 **Redis List** 实现的异步消息队列。队列目录 `queue/` 共 **23 个文件（66 KB）**。

### 基类

- `QueueBase` — 队列消费者基类，封装 Redis List 出队、JSON 反序列化、异常处理
- `SyncBase` — MySQL 同步基类，封装 Redis → MySQL 回写逻辑

### Worker 列表

| Worker                    | 用途                          |
| ------------------------- | ----------------------------- |
| `QueueBoss`               | Boss 活动异步结算              |
| `QueueFantasy`            | 范特西异步处理                |
| `QueueFight`              | 战斗结果异步处理              |
| `QueueFlag`               | 标记数据同步                  |
| `QueueLog`                | 日志写入                      |
| `QueueMatchScore`         | 比赛得分异步处理              |
| `QueueMerge`              | 合服异步处理                  |
| `QueuePlayer`             | 玩家数据写入                  |
| `QueueReload`             | 热加载更新                    |
| `QueueSeason`             | 赛季数据异步处理              |
| `QueueSeasonStatistic`    | 赛季统计                      |
| `QueueSimulate`           | 模拟赛异步处理                |
| `QueueSocket`             | WebSocket 推送                |
| `QueueStatistic`          | 统计异步处理                  |
| `QueueSubscription`       | 订阅异步处理                  |
| `QueueTimer`              | 定时器处理                    |
| `QueueTracer`             | 追踪日志                      |

### 守护进程数量（`StaticConfig` 配置）

| Worker            | 进程数 |
| ----------------- | -----: |
| `sync_mysql`      | 2      |
| `queue_log`       | 4      |
| `queue_tracer`    | 4      |
| `queue_timer`     | 1      |
| `queue_statistic` | 6      |
| `queue_reload`    | 2      |
| `queue_season`    | 4      |
| `queue_fight`     | 4      |
| `queue_flag`      | 6      |
| `queue_player`    | 1      |

---

## 战斗系统

通过 gRPC 调用 Go 战斗服：

```
PHP Controller → Model_User_Fight → GreeterClient（gRPC）
                                    → FightRequest / FightResponse（protobuf）
                                    → Go 战斗引擎 → 返回结果
```

- 协议定义：`pb/fight.proto`
- gRPC 服务：`Greeter`，接口 `FightGreeter` / `FightChannelGreeter`
- PHP 客户端：`pb/Pb/GreeterClient.php`
- protobuf 定义：`FightTeam`、`FightRequest`、`FightResponse`
- 战斗 RPC 地址：`10.21.111.83:9705`（配置 `RPC_HOST`）

---

## 活动系统

活动系统是项目中最复杂的子系统，遵循统一的 **5 层模板模式**：

```
Controller_{ActivityName}
    ├── Model_User_{ActivityName}    （玩家业务逻辑）
    ├── Model_Redis_{ActivityName}   （Redis 缓存层）
    ├── Model_Reload_{ActivityName}  （热加载）
    ├── Dao_Game_Player{ActivityName}（DB 持久化）
    └── Dao_Static_Activity{ActivityName}（配置数据）
```

### 已实现的活动

| 活动           | Controller     | User Model  | Redis Model    | Reload Model  | DAO（Game）           | DAO（Static）                |
| -------------- | -------------- | ----------- | -------------- | ------------- | --------------------- | ---------------------------- |
| 抽奖           | Activitypumping | ActivityPumping | ActivityPumping | ActivityPumping | PlayerActivityPumping | ActivityPumping              |
| 大富翁         | Activitymonopoly | ActivityMonopoly | ActivityMonopoly | ActivityMonopoly | PlayerActivityMonopoly | ActivityMonopoly            |
| 投篮训练       | Activityshooting | ActivityShooting | ActivityShooting | ActivityShooting | PlayerActivityShooting | ActivityShootingTraining    |
| 骰子娃娃       | Activitydoll   | ActivityDoll  | ActivityDoll   | ActivityDoll   | PlayerActivityDoll   | ActivityDollReward           |
| 翻牌           | Activityflop   | ActivityFlop  | ActivityFlop   | ActivityFlop   | —                    | ActivityFlopPos / Reward     |
| 砸金蛋         | Activitytreasure | ActivityTreasure | ActivityTreasure | ActivityTreasure | PlayerActivityTreasure | ActivityTreasure / Gift / Shop |
| 盲盒           | Activitybigthree | ActivityBigThree | ActivityBigThree | ActivityBigThree | PlayerActivityBigThree | —                          |
| 弹珠           | Activitypoker  | ActivityPoker  | ActivityPoker  | ActivityPoker  | —                    | ActivityPoker / Cards / Collect |
| 通行证         | Activitypassport | ActivityPassport | ActivityPassport | ActivityPassport | PlayerActivityPassport | ActivityPassportLevel        |
| 联盟训练       | Activityteamtrain | ActivityTeamTrain | — | ActivityTeamTrain | PlayerActivityTeamTrain | — |
| 球场经营       | Stadium        | Stadium       | PlayerStadium  | Stadium        | PlayerStadium*（10+） | —                            |
| 全明星         | —              | ActivityAllStar | ActivityAllStar | —              | —                    | ActivityAllStar / Stage      |

---

## 守护进程管理

通过 CLI 控制器管理：`Daemon.php` 负责守护进程的启动 / 停止 / 重启。

### Linux 命令

```bash
nba5game_init                          # 全量初始化
nba5game_init index/func/activity      # 增量初始化（活动）
nba5game_daemon_reload                 # 重启全部守护进程
```

对应 CLI 入口：
```bash
/usr/local/php/bin/php /opt/htdocs/nba5game/webroot/cli/index.php request_uri=/Init/index/func/activity
```

### 入口文件

**web 入口** — `webroot/web/index.php`（HTTP API）：
```php
Yaf_Loader::import(__DIR__ . "/../../conf/Constant.php");
$config = require_once(CONFIG_PATH . "Application.php");
$config['application']['directory'] = APP_PATH . "web";
$app = new Yaf_Application($config);
$app->bootstrap()->run();
```

**CLI 入口** — `webroot/cli/index.php`（守护进程 / 定时任务）：
```php
Yaf_Loader::import(__DIR__ . "/../../conf/Constant.php");
$config = require_once(CONFIG_PATH . "Application.php");
$config['application']['directory'] = APP_PATH . "cli";
$app = new Yaf_Application($config);
$app->bootstrap()->getDispatcher()->dispatch(new Yaf_Request_Simple());
```

---

## 静态数据管理

| 类                      | 用途                         |
| ----------------------- | ---------------------------- |
| `Static_Data`           | Redis 缓存读取静态数据        |
| `Static_DbData`         | 从 MySQL 直接读取静态数据     |
| `Static_Redis`          | 静态 Redis 连接（database 4） |
| `Static_CrossData`      | 跨服 Redis 读取               |
| `Static_CrossDbData`    | 跨服 MySQL 读取               |
| `Static_ResetData`      | 静态数据重置逻辑              |
| `Static_CrossResetData` | 跨服静态数据重置              |
| `Static_NotifyData`     | 静态数据变更通知              |

- 访问方式：`M('Static_Parameter')` / `M('Static_Shop')`
- 默认缓存 30 天（`STATIC_REDIS.expire`）
- 更新后通过 `Model_Reload_*` 热加载

---

## 错误处理

- 业务异常通过 `E($statusCode)` 抛出
- 输出格式：`{"status": $code, "msg": $msg}`（HTTP 200）
- 状态码常量定义在 `Constant_Status`
- 框架层异常由 Yaf 的 `catchException` 配置捕获
- 白名单停服维护：`checkWhiteList()` / `checkNoticeStop()` / `checkServerMaintain()`

---

## 日志

- 日志目录：`log/` + `log/daemon/`
- 日志组件：`LogCore`，支持按日期分割
- 调试日志：`/tmp/nba5_debug.log`（`DEBUG_LOG` 配置）
- 守护进程 Monitor：`Monitor.php`

---

## 关键依赖

| 依赖                    | 用途                   |
| ----------------------- | ---------------------- |
| hashids/hashids ^5.0    | 数字 ID 混淆           |
| wxgame/*                | 微信小游戏加解密        |

---

## 开发原则

1. **Redis 优先**：玩家在线操作的数据优先写入 Redis，MySQL 异步同步
2. **Model 即服务**：所有业务逻辑封装在 `Model_*` 类中，Controller 只做参数校验和响应组装
3. **DAO 层透明**：数据层继承 `Dao_Base`，必须实现 `assignTableName()`，不包含业务逻辑
4. **常量集中管理**：所有魔法数字 / 状态码 / 参数 ID 应定义在 `Constant_*` 类中
5. **静态数据只读**：通过 `Static_Data` 统一访问，避免直连 DB
6. **队列解耦**：耗时或可异步的操作投递到 Redis 队列，由 Worker 消费
7. **热加载支持**：游戏配置更新通过 `Model_Reload_*` 机制，不重启进程
8. **不闭合 PHP 标签**：纯 PHP 文件末尾不加 `?>`
9. **UTF-8 without BOM**
10. **类名 = 文件名**：Yaf Loader 按此规则自动加载
