<?php

/**
 * SEO Metadata extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2018 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\seometadata\event;

use alfredoramos\seometadata\includes\helper;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class listener implements EventSubscriberInterface
{
	/** @var helper */
	protected $helper;

	/**
	 * Listener constructor.
	 *
	 * @param helper $helper
	 *
	 * @return void
	 */
	public function __construct(helper $helper)
	{
		$this->helper = $helper;
	}

	/**
	 * Assign functions defined in this class to event listeners in the core.
	 *
	 * @return array
	 */
	static public function getSubscribedEvents()
	{
		return [
			'core.page_header_after' => 'page_header',
			'core.viewforum_modify_page_title' => 'viewforum',
			'core.viewtopic_modify_post_data' => 'viewtopic',
			'core.viewtopic_post_row_after' => 'post_row',
			'core.memberlist_view_profile' => 'viewprofile'
		];
	}

	/**
	 * Assign default template variables.
	 *
	 * @param object $event
	 *
	 * @return void
	 */
	public function page_header($event)
	{
		$this->helper->set_metadata([
			'title' => $event['page_title']
		]);

		$this->helper->metadata_template_vars();
	}

	/**
	 * Assign forum template variables.
	 *
	 * @param object $event
	 *
	 * @return void
	 */
	public function viewforum($event)
	{
		// Meta data helper
		$data = [
			'description' => $event['forum_data']['forum_desc'],
			'image' => $this->helper->forum_image(
				$event['forum_data']['forum_image'],
				$event['forum_data']['forum_id']
			)
		];

		$this->helper->set_metadata($data);
	}

	/**
	 * Assign topic template variables.
	 *
	 * @param object $event
	 *
	 * @return void
	 */
	public function viewtopic($event)
	{
		// Meta data helper
		$data = [];

		// Helpers
		$first_post_id = $event['topic_data']['topic_first_post_id'];
		$post_id = $first_post_id;
		$data['title'] = $event['topic_data']['topic_title'];
		$data['author'] = $this->helper->extract_author($event['topic_data']['topic_first_poster_name'], $event['topic_data']['topic_poster']);
		$data['published_time'] = (int) $event['topic_data']['topic_time'];
		$data['section'] = $event['topic_data']['forum_name'];
		$data['description'] = '';
		$data['text'] = '';

		if (!empty($event['rowset'][$first_post_id]['post_text']))
		{
			$data['text'] = $event['rowset'][$first_post_id]['post_text'];
		}

		// Extract description
		if ($this->helper->check_replies() && $this->helper->is_reply($event['post_list'], $first_post_id, $post_id))
		{
			$data['description'] = $this->helper->extract_description($post_id);
			$data['author'] = $this->helper->extract_author(null, null, $post_id);
		}
		else if ((int) $event['start'] > 0)
		{
			$data['description'] = $this->helper->extract_description($first_post_id);
			$data['text'] = $data['description'];
			$data['author'] = $this->helper->extract_author(null, null, $first_post_id);
		}
		else if (!empty($data['text']))
		{
			$data['description'] = $data['text'];
		}

		if (empty($data['text']))
		{
			$data['text'] = $this->helper->extract_description($first_post_id);
		}

		// Extract image
		$data['image'] = $this->helper->extract_image($data['description'], $post_id, $event['topic_data']['forum_id']);

		$this->helper->set_metadata($data);
	}

	/**
	 * Assign post template variables.
	 *
	 * @param object $event
	 *
	 * @return void
	 */
	public function post_row($event)
	{
		$post_id = (int) $event['row']['post_id'];
		$first_post_id = (int) ($event['topic_data']['topic_first_post_id'] ?? 0);

		if (empty($post_id) || empty($event['row']['post_text']) || (!empty($first_post_id) && $post_id === $first_post_id))
		{
			return;
		}

		// Meta data helper
		$data = [];

		// Helpers
		$data['comment'] = [
			'identifier' => $this->helper->generate_post_url($event['row']['post_id']),
			'text' => $this->helper->clean_post_data($event['row']['post_text']),
			'date' => (int) $event['row']['post_time'],
			'author' => $this->helper->extract_author($event['row']['username'], $event['row']['user_id'])
		];

		$this->helper->set_metadata($data);
	}

	public function viewprofile($event)
	{
		if (empty($event['member']) || !$this->helper->public_profiles_enabled())
		{
			return;
		}

		$this->helper->set_profile_metadata($event['member']);

		// Meta data helper
		$data = [];

		// Helpers
		$data['profile'] = $this->helper->extract_profile($event['member']);
		$data['image'] = $this->helper->extract_profile_image($event['member']);

		$this->helper->set_metadata($data);
	}
}
