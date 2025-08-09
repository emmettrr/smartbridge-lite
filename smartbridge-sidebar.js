(() => {
	const { registerPlugin } = wp.plugins;
	const { PluginSidebar } = wp.editor;
	const { PanelBody } = wp.components;
	const { createElement, useState, useEffect } = wp.element;

	registerPlugin('smarli-sidebar', {
		render: function () {
			const [links, setLinks] = useState([]);
			const [loading, setLoading] = useState(true);

			useEffect(() => {
				fetch(SMARLI_DATA.ajax_url, {
					method: 'POST',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: new URLSearchParams({
						action: 'smarli_get_links',
						nonce: SMARLI_DATA.nonce,
						post_id: SMARLI_DATA.post_id
					})
				})
				.then(r => r.json())
				.then(data => {
					setLinks(data?.data || []);
					setLoading(false);
				});
			}, []);

			const content = loading
				? createElement('p', null, 'Loading suggestions…')
				: (links.length
						? links.map((l, i) =>
							createElement('p', { key: i },
								createElement('a', { href: l.link, target: '_blank', rel: 'noreferrer' },
									`${l.title} (${l.score})`
								)
							)
						)
						: createElement('p', null, 'No suggestions found.')
					);

			return createElement(
				PluginSidebar,
				{ name: 'smarli-sidebar', title: 'SmartBridge Suggestions' },
				createElement(PanelBody, null, content)
			);
		}
	});
})();
