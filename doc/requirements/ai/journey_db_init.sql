-- ===================================================
-- 新版征程 (Journey) - 数据库初始化 SQL
-- 已通过 PHP 脚本直接创建并填充数据
-- 此 SQL 供参考 / 其他环境部署使用
-- 数据库: 5nba_static / 5nba_game
-- ===================================================

-- 1. 章节表 (5nba_static)
-- DROP TABLE IF EXISTS `journey_chapter`;
CREATE TABLE IF NOT EXISTS `journey_chapter` (
    `id` int NOT NULL AUTO_INCREMENT,
    `chapter_name` varchar(64) NOT NULL DEFAULT '' COMMENT '章节名称',
    `chapter_type` tinyint NOT NULL DEFAULT '1' COMMENT '1=国家队 2=俱乐部',
    `chapter_num` smallint NOT NULL DEFAULT '0' COMMENT '章节序号',
    `unlock_need_level_id` int NOT NULL DEFAULT '0' COMMENT '需通关关卡ID(0=无条件)',
    `state` tinyint NOT NULL DEFAULT '1' COMMENT '0=关闭 1=开启',
    `create_time` int NOT NULL DEFAULT '0',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='征程章节定义';

-- 2. 关卡表 (5nba_static)
-- DROP TABLE IF EXISTS `journey_level`;
CREATE TABLE IF NOT EXISTS `journey_level` (
    `id` int NOT NULL AUTO_INCREMENT,
    `chapter_id` int NOT NULL DEFAULT '0' COMMENT '所属章节ID',
    `level_num` smallint NOT NULL DEFAULT '0' COMMENT '关卡序号',
    `npc_id` int NOT NULL DEFAULT '0' COMMENT 'NPC ID',
    `npc_float_attr_num` int NOT NULL DEFAULT '0' COMMENT '浮动属性值(难度控制)',
    `reward_detail_id` int NOT NULL DEFAULT '0' COMMENT '首通奖励ID',
    `state` tinyint NOT NULL DEFAULT '1' COMMENT '0=关闭 1=开启',
    `create_time` int NOT NULL DEFAULT '0',
    PRIMARY KEY (`id`),
    KEY `chapter_id` (`chapter_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='征程关卡定义';

-- 3. 玩家征程进度表 (5nba_game)
-- DROP TABLE IF EXISTS `player_journey`;
CREATE TABLE IF NOT EXISTS `player_journey` (
    `id` int NOT NULL AUTO_INCREMENT,
    `player_id` int NOT NULL DEFAULT '0' COMMENT '玩家ID',
    `last_level_id` int NOT NULL DEFAULT '0' COMMENT '最后通关关卡ID',
    `last_chapter_id` int NOT NULL DEFAULT '0' COMMENT '当前章节ID',
    `create_time` int NOT NULL DEFAULT '0',
    `update_time` int NOT NULL DEFAULT '0',
    PRIMARY KEY (`id`),
    UNIQUE KEY `player_id` (`player_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='玩家征程进度';

-- 4. 玩家关卡奖励领取记录表 (5nba_game)
-- DROP TABLE IF EXISTS `player_journey_level_reward`;
CREATE TABLE IF NOT EXISTS `player_journey_level_reward` (
    `id` int NOT NULL AUTO_INCREMENT,
    `player_id` int NOT NULL DEFAULT '0' COMMENT '玩家ID',
    `level_id` int NOT NULL DEFAULT '0' COMMENT '关卡ID',
    `create_time` int NOT NULL DEFAULT '0',
    PRIMARY KEY (`id`),
    UNIQUE KEY `player_level` (`player_id`, `level_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='玩家关卡奖励领取记录';

-- ===================================================
-- 征程配置说明
-- 征程主配置使用现有 parameter 表存储，无需新建表
-- 分配一个 SOLID_PARAMETER_JOURNEY 参数 ID
-- param_value JSON: {"energy_type":40,"energy_num":10,"energy_max":200,"level_pass_type":1}
-- ===================================================
