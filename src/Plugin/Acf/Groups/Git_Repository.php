<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Acf\Groups;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;

defined( 'ABSPATH' ) || exit;

class Git_Repository extends Group {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME = self::GROUP_NAME_PREFIX . 'git-repository';

	/**
	 * @label Repository ID
	 * @instructions To find your GitLab repository ID: <br> 1. Open your repository. <br> 2. In the 'Project Information' block on the right, click the three dots icon. <br> 3. Click 'Copy project ID'.
	 */
	public string $id;
	/**
	 * @label Access Token
	 * @instructions To get your GitLab access token: <br> 1. Open your GitLab profile. <br> 2. In the left menu, open 'Access → Personal Access Tokens'. <br> 3. Create a token with the 'api' scope and copy it. <br> Group and Project tokens also work if you have a paid GitLab account.
	 */
	public string $access_token;
	/**
	 * @label Repository Name
	 * @instructions Assign a name to your repository, which will appear as a new tab in the list table.
	 */
	public string $name;
}
