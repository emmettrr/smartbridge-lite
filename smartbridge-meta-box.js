const { registerPlugin } = wp.plugins;
const { PluginSidebar } = wp.editPost;
const { PanelBody, Button } = wp.components;
const { useState, useEffect } = wp.element;

registerPlugin('smartbridge-sidebar', {
    render: () => {
        const [links, setLinks] = useState([]);
        const [loading, setLoading] = useState(true);
        const [status, setStatus] = useState('');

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

        const recalc = () => {
            setStatus('Updating...');
            fetch(SmartBridgeData.ajax_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'recalculate_embedding',
                    nonce: SmartBridgeData.nonce,
                    post_id: SmartBridgeData.post_id
                })
            })
            .then(res => res.json())
            .then(data => {
                setStatus(data.success ? 'Updated!' : 'Failed');
                setTimeout(() => setStatus(''), 2000);
            });
        };

        return (
            <PluginSidebar name="smartbridge-sidebar" title="SmartBridge Suggestions">
                <PanelBody>
                    {loading ? (
                        <p>Loading suggestions...</p>
                    ) : links.length ? (
                        links.map((item, index) => (
                            <p key={index}>
                                <a href={item.link} target="_blank" rel="noreferrer">{item.title}</a> ({item.score})
                            </p>
                        ))
                    ) : (
                        <p>No suggestions found.</p>
                    )}
                    <Button isPrimary onClick={recalc}>Recalculate Embedding</Button>
                    {status && <p>{status}</p>}
                </PanelBody>
            </PluginSidebar>
        );
    }
});