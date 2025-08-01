const { registerPlugin } = wp.plugins;
const { PluginSidebar } = wp.editor;
const { PanelBody } = wp.components;
const { createElement, useState, useEffect } = wp.element;
const { select } = wp.data;

registerPlugin('smartbridge-sidebar', {
    render: function () {
        const postType = select('core/editor').getCurrentPostType();
        if (postType !== 'post' && postType !== 'page') return null;

        const [links, setLinks] = useState([]);
        const [loading, setLoading] = useState(true);

        useEffect(function () {
            fetch(SmartBridgeData.ajax_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'get_smartbridge_links',
                    nonce: SmartBridgeData.nonce,
                    post_id: SmartBridgeData.post_id
                })
            })
            .then(res => res.json())
            .then(data => {
                setLinks(data.data || []);
                setLoading(false);
            });
        }, []);

        const content = loading
            ? createElement('p', null, 'Loading...')
            : (links.length
                ? links.map((link, i) =>
                    createElement('p', { key: i },
                        createElement('a', {
                            href: link.link,
                            target: '_blank',
                            rel: 'noreferrer'
                        }, `${link.title} (${link.score})`)
                    )
                )
                : createElement('p', null, 'No suggestions found.')
            );

        return createElement(
            PluginSidebar,
            { name: 'smartbridge-sidebar', title: 'SmartBridge Suggestions' },
            createElement(PanelBody, null, content)
        );
    }
});
