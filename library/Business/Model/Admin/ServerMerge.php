<?php
/**
 * 合服配置
 */
class Model_Admin_ServerMerge extends Dao_Static_ServerMerge {

    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Cross_Server');
    }

    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->dao->findById($data['id']??0);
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
        $oldServerIds = json_decode($data['old_server_id'], true);
        $ids = [];
        $this->beginTransaction();
        try {
            foreach ($oldServerIds as $oldServerId){
                $row = $this->dao->findById($oldServerId);
                $saveData = [
                    'new_server_id'=> $data['new_server_id']??(!empty($row)?$row['new_server_id']:''),
                    'merge_start_time'=> $data['merge_start_time']??(!empty($row)?$row['merge_start_time']:0),
                    'merge_finish_time'=> $data['merge_finish_time']??(!empty($row)?$row['merge_finish_time']:0),
                    'state' => $data['state']??(!empty($row)?$row['state']:0),
                ];
                if(!empty($row)){
                    $bol = $this->dao->update($saveData, "id=?", [$oldServerId]);
                    if($bol === false){
                        throw new Exception("修改数据失败");
                        E(-500, '修改数据失败');
                    }
                    $id = $oldServerId;
                }else{
                    $saveData['id'] = $oldServerId;
                    $id = $this->dao->insert($saveData);
                    if(!$id){
                        throw new Exception("新增数据失败");
                    }
                }
                $ids[] = $id;
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }
        return ['id'=>$ids];
    }

    /**
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($id){
        Static_ResetData::servermerge($id);
    }
}
