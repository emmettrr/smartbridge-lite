const { registerPlugin } = wp.plugins;
const { PluginSidebar } = wp.editPost;
const { PanelBody } = wp.components;
const { useState, useEffect } = wp.element;

registerPlugin('smartbridge-sidebar', {
    render: () => {
        const [links, setLinks] = useState([]);
        const [loading, setLoading] = useState(true);

        useEffect(() => {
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

        return (
            <PluginSidebar name="smartbridge-sidebar" title="SmartBridge Suggestions">
                <PanelBody>
                    {loading ? (
                        <p>Loading...</p>
                    ) : links.length ? (
                        links.map((link, i) => (
                            <p key={i}>
                                <a href={link.link} target="_blank" rel="noreferrer">
                                    {link.title} ({link.score})
                                </a>
                            </p>
                        ))
                    ) : (
                        <p>No suggestions found.</p>
                    )}
                </PanelBody>
            </PluginSidebar>
        );
    }
});