const { registerPlugin } = wp.plugins;
const { PluginSidebar } = wp.editPost;
const { PanelBody, Button } = wp.components;
const { useState, useEffect } = wp.element;

registerPlugin('smartbridge-sidebar', {
  render: () => {
    const [links, setLinks] = useState([]);
    const [loading, setLoading] = useState(true);
    const [status, setStatus] = useState('');

    const fetchLinks = () => {
      setLoading(true);
      fetch(SmartBridgeData.ajax_url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
          action: 'get_smartbridge_links',
          nonce: SmartBridgeData.nonce,
          post_id: SmartBridgeData.post_id,
        }),
      })
        .then((res) => res.json())
        .then((data) => {
          setLinks(data.data || []);
          setLoading(false);
        })
        .catch(() => {
          setLinks([]);
          setLoading(false);
        });
    };

    const recalcEmbedding = () => {
      setStatus('Updating...');
      fetch(SmartBridgeData.ajax_url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
          action: 'recalculate_embedding',
          nonce: SmartBridgeData.nonce,
          post_id: SmartBridgeData.post_id,
        }),
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            setStatus('Updated!');
            fetchLinks(); // refresh suggestions
          } else {
            setStatus('Failed to update');
          }
          setTimeout(() => setStatus(''), 3000);
        });
    };

    useEffect(() => {
      fetchLinks();
    }, []);

    return (
      <PluginSidebar name="smartbridge-sidebar" title="SmartBridge Suggestions">
        <PanelBody title="Related Posts" initialOpen={true}>
          {loading ? (
            <p>Loading suggestions...</p>
          ) : links.length ? (
            links.map((item, index) => (
              <p key={index}>
                <a href={item.link} target="_blank" rel="noreferrer">
                  {item.title}
                </a>
              </p>
            ))
          ) : (
            <p>No suggestions found.</p>
          )}
          <Button isPrimary onClick={recalcEmbedding}>
            Recalculate Embedding
          </Button>
          {status && <p>{status}</p>}
        </PanelBody>
      </PluginSidebar>
    );
  },
});