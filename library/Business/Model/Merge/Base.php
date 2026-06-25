<?php
class Model_Merge_Base extends Model_User_Base {

    //批量提交取模基数
    protected int $pipeMod = 200;

    //分页请求数量
    protected int $pageSize = 500;

    protected int $expire = 86400 * 15;

    protected function clear() {}
}