<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 使用 xxtui.com 推送评论通知到短信和微信
 * 
 * @package CommentPusherNew
 * @author flyhunterl
 * @version 2.0.0
 * @link https://github.com/flyhunterl/CommentPusher-New
 */
class CommentPusherNew_Plugin implements Typecho_Plugin_Interface
{
    /**
     * 激活插件方法,如果激活失败,直接抛出异常
     * 
     * @access public
     * @return void
     * @throws Typecho_Plugin_Exception
     */
    public static function activate()
    {
        Typecho_Plugin::factory('Widget_Feedback')->comment = array('CommentPusherNew_Plugin', 'pushComment');
        Typecho_Plugin::factory('Widget_Comments_Edit')->finishComment = array('CommentPusherNew_Plugin', 'pushComment');
        return _t('插件已经激活，请设置推送API Key');
    }
    
    /**
     * 禁用插件方法,如果禁用失败,直接抛出异常
     * 
     * @static
     * @access public
     * @return void
     * @throws Typecho_Plugin_Exception
     */
    public static function deactivate()
    {
        return _t('插件已被禁用');
    }
    
    /**
     * 获取插件配置面板
     * 
     * @access public
     * @param Typecho_Widget_Helper_Form $form 配置面板
     * @return void
     */
    public static function config(Typecho_Widget_Helper_Form $form)
    {
        // 微信公众号API Key配置
        $wechatApiKey = new Typecho_Widget_Helper_Form_Element_Text(
            'wechatApiKey', 
            NULL,
            '',
            _t('微信公众号 API Key'),
            _t('请输入你的 xxtui.com 微信公众号推送API Key')
        );
        $form->addInput($wechatApiKey);

        $wechatEnabled = new Typecho_Widget_Helper_Form_Element_Radio(
            'wechatEnabled',
            array(
                '1' => _t('启用'),
                '0' => _t('禁用')
            ),
            '0',
            _t('启用微信公众号推送'),
            _t('是否启用微信公众号推送功能（注意：启用聚合推送后将自动禁用）')
        );
        $wechatEnabled->setAttribute('id', 'wechatEnabled');
        $form->addInput($wechatEnabled);

        // 手机短信API Key配置
        $smsApiKey = new Typecho_Widget_Helper_Form_Element_Text(
            'smsApiKey', 
            NULL,
            '',
            _t('手机短信 API Key'),
            _t('请输入你的 xxtui.com 手机短信推送API Key')
        );
        $form->addInput($smsApiKey);

        $smsEnabled = new Typecho_Widget_Helper_Form_Element_Radio(
            'smsEnabled',
            array(
                '1' => _t('启用'),
                '0' => _t('禁用')
            ),
            '0',
            _t('启用手机短信推送'),
            _t('是否启用手机短信推送功能（注意：启用聚合推送后将自动禁用）')
        );
        $smsEnabled->setAttribute('id', 'smsEnabled');
        $form->addInput($smsEnabled);

        // 聚合推送API Key配置
        $aggregateApiKey = new Typecho_Widget_Helper_Form_Element_Text(
            'aggregateApiKey', 
            NULL,
            '',
            _t('聚合推送 API Key'),
            _t('请输入你的 xxtui.com 聚合推送API Key（启用后将禁用微信公众号和手机短信推送）')
        );
        $form->addInput($aggregateApiKey);

        $aggregateEnabled = new Typecho_Widget_Helper_Form_Element_Radio(
            'aggregateEnabled',
            array(
                '1' => _t('启用'),
                '0' => _t('禁用')
            ),
            '0',
            _t('启用聚合推送'),
            _t('启用后微信公众号和手机短信推送将被禁用')
        );
        $aggregateEnabled->setAttribute('id', 'aggregateEnabled');
        $form->addInput($aggregateEnabled);
        
        // 添加配置说明文字
        $note = new Typecho_Widget_Helper_Form_Element_Hidden(
            'note',
            NULL,
            '',
            _t('注意：启用聚合推送后，微信公众号和手机短信推送将自动禁用')
        );
        $form->addInput($note);
    }
    
    /**
     * 个人用户的配置面板
     * 
     * @access public
     * @param Typecho_Widget_Helper_Form $form
     * @return void
     */
    public static function personalConfig(Typecho_Widget_Helper_Form $form)
    {
    }

    /**
     * 发送推送请求到 xxtui.com
     * 
     * @access private
     * @param string $apiKey API Key
     * @param string $content 推送内容
     * @param string $channel 推送渠道
     * @param string $title 推送标题
     * @param string $from 推送来源
     * @return array|false
     */
    private static function sendRequest($apiKey, $content, $channel, $title = '推送成功', $from = 'Comment')
    {
        try {
            $url = 'https://www.xxtui.com/xxtui/' . $apiKey;
            
            // 检查API Key类型，如果是sk_或gk_开头，则不传channel参数
            $data = array(
                "content" => $content,
                "title" => $title,
                "from" => $from
            );
            
            // 只有非sk_和gk_开头的API Key才需要channel参数
            if (strpos($apiKey, 'sk_') !== 0 && strpos($apiKey, 'gk_') !== 0) {
                $data["channel"] = $channel;
            }
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            // 详细记录调试信息
            error_log('xxtui.com 推送调试信息:');
            error_log('URL: ' . $url);
            error_log('HTTP Code: ' . $httpCode);
            error_log('CURL Error: ' . $curlError);
            error_log('Response: ' . $response);
            error_log('Request Data: ' . json_encode($data, JSON_UNESCAPED_UNICODE));
            
            if ($response === false) {
                throw new Exception('请求失败: ' . $curlError);
            }
            
            $result = json_decode($response, true);
            if ($httpCode != 200 || empty($result)) {
                throw new Exception('推送失败: HTTP=' . $httpCode . ', Response=' . $response);
            }
            
            // 只记录日志，不显示通知
            error_log('xxtui.com 推送成功 - 渠道: ' . $channel);
            return $result;
            
        } catch (Exception $e) {
            // 记录错误日志
            error_log('xxtui.com 推送异常: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 推送评论通知
     * 
     * @access public
     * @param array $comment 评论结构
     * @param Widget_Comments_Edit|Widget_Feedback $widget 评论组件
     * @return array
     */
    public static function pushComment($comment, $widget)
    {
        // 获取文章标题
        $db = Typecho_Db::get();
        $post = $db->fetchRow($db->select('title')
            ->from('table.contents')
            ->where('cid = ?', $comment['cid']));
        
        // 构建推送内容（限制长度）
        $content = "评论通知：评论者：" . $comment['author'] . " 评论内容：" . mb_substr($comment['text'], 0, 100) . " 文章标题：" . mb_substr($post['title'], 0, 50);
        $content = mb_substr($content, 0, 2000); // 确保不超过2000字符
        
        // 获取配置
        $options = Helper::options();
        $plugin = $options->plugin('CommentPusherNew');
        
        $wechatApiKey = $plugin->wechatApiKey;
        $wechatEnabled = $plugin->wechatEnabled;
        $smsApiKey = $plugin->smsApiKey;
        $smsEnabled = $plugin->smsEnabled;
        $aggregateApiKey = $plugin->aggregateApiKey;
        $aggregateEnabled = $plugin->aggregateEnabled;
        
        // 标题限制20字符
        $pushTitle = mb_substr("新评论", 0, 20);
        
        // 如果启用聚合推送，则只发送聚合推送
        if ($aggregateEnabled == '1' && !empty($aggregateApiKey)) {
            self::sendRequest($aggregateApiKey, $content, 'WX_MP', $pushTitle, 'Comment');
            return $comment;
        }
        
        // 分别发送微信公众号和手机短信推送
        if ($wechatEnabled == '1' && !empty($wechatApiKey)) {
            self::sendRequest($wechatApiKey, $content, 'WX_MP', $pushTitle, 'Comment');
        }
        
        if ($smsEnabled == '1' && !empty($smsApiKey)) {
            self::sendRequest($smsApiKey, $content, 'SMS_VOICE', $pushTitle, 'Comment');
        }
        
        return $comment;
    }
}