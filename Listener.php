<?php namespace Hampel\TemplateParent;

class Listener
{
	public static function templaterGlobalData(\XF\App $app, array &$data, $reply)
	{
		if ($app instanceof \XF\Pub\App && $reply && $reply instanceof \XF\Mvc\Reply\View)
		{
			$controller = $reply->getControllerClass();
			$action = $reply->getAction();

			if (($controller == 'XF:Forum' || $controller == 'XF\Pub\Controller\ForumController') && $action == 'Forum')
			{
				$data['reply']['templateParent'] = 'forum_view';
			}
			elseif (($controller == 'XF:Thread' || $controller == 'XF\Pub\Controller\ThreadController') && $action == 'Index')
			{
				$data['reply']['templateParent'] = 'thread_view';
			}
		}
	}

	/**
	 * Declares which of this add-on's settings are secrets, for an add-on that reports a forum's
	 * configuration with the secrets removed. This add-on has no options and reads no config.php
	 * keys, so there is nothing to declare.
	 *
	 * Revisit this when an option or a config.php key is added.
	 *
	 * @param array $declarations
	 */
	public static function adminApiRedaction(array &$declarations)
	{
		$declarations['Hampel/TemplateParent'] = [];
	}
}
