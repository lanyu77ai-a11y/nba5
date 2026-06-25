<?php

/**
 * @Notes:宝箱掉落
 * @Interface Model_Admin_Item
 * @author: Lvzhaoxing
 * @Time: 2023/4/17   18:06
 */
class Model_Admin_DropBase extends Dao_Static_Item {

    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_DropBase');
    }

    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->dao->find('drop_id=? and detail_index=?', [$data['drop_id'], $data['detail_index']]);
        switch ($data['_action']??''){
            case 'add':
            case 'copy':
                if(!empty($row)){
                    E(-500,'当前ID已被占用：'.$data['id']);
                }
                break;
            case 'edit'://仅修改
                if(empty($row)){
                    E(-500,'数据不存在');
                }
                break;
            case 'sync'://存在则修改，不存在则新增
                break;
        }
        if($data['award_type'] == 100){//道具
            $errorMeg = M('Admin_Validate')->validData(['item'=>$data['award_id']]);
            if(!empty($errorMeg)){
                E(-500,$errorMeg);
            }
        }else if($data['award_type'] == 101){//卡牌
            $errorMeg = M('Admin_Validate')->validData(['card'=>$data['award_id']]);
            if(!empty($errorMeg)){
                E(-500,$errorMeg);
            }
        }
        /*if(!empty($data['reward_detail_id'])){
            $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']]);
            if(!empty($errorMeg)){
                E(-500,$errorMeg);
            }
        }*/
    }

    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @param    [type]       $row  [空则是推送新增]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id'];
        $saveData = [
            'title'=> $data['title']??(!empty($row)?$row['title']:''),
            'drop_id'=> $data['drop_id']??(!empty($row)?$row['drop_id']:0),
            'detail_index' => $data['detail_index']??(!empty($row)?$row['detail_index']:0),
            'version' => $data['version']??(!empty($row)?$row['version']:''),
            'award_type' => $data['award_type']??(!empty($row)?$row['award_type']:0),
            'award_id' => $data['award_id']??(!empty($row)?$row['award_id']:0),
            'award_num'=> $data['award_num']??(!empty($row)?$row['award_num']:0),
            'weight' => $data['weight']??(!empty($row)?$row['weight']:0),
            'rare_weight'=> $data['rare_weight']??(!empty($row)?$row['rare_weight']:0),
            //'reward_detail_id' => $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $id = $row['id'];
                $bol = $this->dao->update($saveData, "id=?", [$id]);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                $id = $this->dao->insert($saveData);
                if(!$id){
                    throw new Exception("新增数据失败");
                }
            }

            $dropRow = [];
            if(isset($data['drop'])){
                $drop = json_decode($data['drop'], true);
                $drop['_action'] = 'sync';
                M('Admin_Drop')->validData($drop, $dropRow);
                if(!empty($dropRow)){
                    Dao('Static_Drop')->update(['name'=>$drop['name'], 'intro'=>$drop['intro']], "id=?", [$dropRow['id']]);
                }else{
                    Dao('Static_Drop')->insert(['id'=>$drop['id'], 'name'=>$drop['name'], 'intro'=>$drop['intro']]);
                }
            }

            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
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
        $dropBaseInfo = $this->dao->findById($id);
        Static_ResetData::dropbase($dropBaseInfo['drop_id']);
    }



}
