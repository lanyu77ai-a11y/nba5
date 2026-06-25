<?php
/**
 * 道具
 */
class Model_Admin_Item extends Dao_Static_Item {
    private $maxId = 1000001;
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Item');
    }

    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->dao->findById($data['id']??0);
        switch ($data['_action']){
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
        }
        //类型检测
        switch ($data['type']){
            case 5://宝箱
                $dropId = $data['drop_ids']??0;
                list($dropId) = explode(':', $dropId);
                $errorMeg = M('Admin_Validate')->validData(['drop'=>$dropId]);
                if(!empty($errorMeg)){
                    E(-500,$errorMeg);
                }
                break;
            case 10://卡包
                list($cardShopId) = explode('|', $data['args']);
                $errorMeg = M('Admin_Validate')->validData(['card_shop'=>$cardShopId??0]);
                if(!empty($errorMeg)){
                    E(-500,$errorMeg);
                }
                break;
            case 11://卡牌
                list($cardId) = explode('|', $data['args']);
                $errorMeg = M('Admin_Validate')->validData(['card'=>$cardId??0]);
                if(!empty($errorMeg)){
                    E(-500,$errorMeg);
                }
                break;
            
            case 22://战术经验
            case 25://战术经验
                break;
            case 90://自选包
                if(!empty($data['detail_data'])){
                    $detailData = json_decode($data['detail_data'], 1);
                }
                break;
        }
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
        $id = $data['id']??0;
        $saveData = [
            'name'=> $data['name']??(!empty($row)?$row['name']:''),
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'sub_type' => $data['sub_type']??(!empty($row)?$row['sub_type']:0),
            'quality' => $data['quality']??(!empty($row)?$row['quality']:0),
            'icon'=> $data['icon']??(!empty($row)?$row['icon']:''),
            'validity_time' => $data['validity_time']??(!empty($row)?$row['validity_time']:0),
            'limit_use' => $data['limit_use']??(!empty($row)?$row['limit_use']:0),
            'back_price'=> $data['back_price']??(!empty($row)?$row['back_price']:0),
            'drop_ids' => $data['drop_ids']??(!empty($row)?$row['drop_ids']:''),
            'args' => $data['args']??(!empty($row)?$row['args']:''),
            'short_intro' => $data['short_intro']??(!empty($row)?$row['short_intro']:''),
            'intro' => $data['intro']??(!empty($row)?$row['intro']:''),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'batch_no' => $data['batch_no']??(!empty($row)?$row['batch_no']:0),
            'trade_reward' => $data['trade_reward']??(!empty($row)?$row['trade_reward']:''),
            'trade_start_time' => $data['trade_start_time']??(!empty($row)?$row['trade_start_time']:0),
            'uptime' => time(),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->dao->update($saveData, "id=?", [$id]);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }else{
                    $maxId = $this->dao->getMaxId();
                    if($maxId < $this->maxId){
                        $saveData['id'] = $this->maxId;
                    }
                }
                $id = $this->dao->insert($saveData);
                if(!$id){
                    throw new Exception("新增数据失败");
                }
            }
            if(isset($data['detail_data']) && !empty($data['detail_data'])){//detail数据
                $detailModel = M('Admin_ItemPackage');
                $detail = json_decode($data['detail_data'], 1);
                foreach ($detail as $key => $value) {
                    $value['parent_item_id'] = $id;
                    $row = [];
                    $detailModel->validData($value, $row);
                    $detailModel->saveData($value, $row);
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
        Static_ResetData::item($id);
    }
}
