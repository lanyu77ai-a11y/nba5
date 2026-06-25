<?php
class Static_DbData
{
", true);
    }

    /**
     * 获取章节列表
     * @return array
     */
    public static function getJourneyChapterList()
    {
        return Dao('Static_JourneyChapter')->find('state = ?', array(1), 'chapter_num asc');
    }

    /**
     * 获取指定章节信息
     * @param $id
     * @return mixed
     */
    public static function getJourneyChapterInfo($id)
    {
        return Dao('Static_JourneyChapter')->findById($id);
    }

    /**
     * 获取指定章节下关卡列表
     * @param $chapterId
     * @return array
     */
    public static function getJourneyLevelList($chapterId)
    {
        return Dao('Static_JourneyLevel')->find('chapter_id = ? and state = ?', array($chapterId, 1), 'level_num asc');
    }

    /**
     * 获取指定关卡信息
     * @param $levelId
     * @return mixed
     */
    public static function getJourneyLevelInfo($levelId)
    {
        return Dao('Static_JourneyLevel')->findById($levelId);
    }

}
