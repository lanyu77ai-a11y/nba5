<?php

/**
 * @Notes:蓝卡明细
 * @Interface Model_Admin_CardShine
 * @author: Lvzhaoxing
 * @Time: 2023/7/26   17:47
 */
class Model_Admin_CardShine extends Dao_Static_CardShine {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_CardShine');
    }
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->dao->findById($data['id']??0);
        $cardRow = Dao('Static_Card')->findById($data['id']);
        if($cardRow['quality'] != 601){
            throw new Exception('当前卡牌不是蓝卡'.$data['id']);
        }
    }

    /**
     * [saveData 保存数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'number' => $data['number']??(!empty($row)?$row['number']:''),
            'season' => $data['season']??(!empty($row)?$row['season']:''),
            'match_type' => $data['match_type']??(!empty($row)?$row['match_type']:''),
            'match_score' => $data['match_score']??(!empty($row)?$row['match_score']:''),
            'conetnt' => $data['conetnt']??(!empty($row)?$row['conetnt']:''),
            'match_time' => $data['match_time']??(!empty($row)?$row['match_time']:0),
            'uptime' => tt_time(),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->dao->update($saveData, "id=?", [$id]);
            if($bol === false){
                throw new Exception("修改数据失败");
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->dao->insert($saveData);
            if($id <= 0){
                throw new Exception("新增数据失败");
            }
        }

        return ['id'=>$id];
    }

    /**
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($id){
        Static_ResetData::cardbook($id);
    }
}
