import React, { useEffect, useState } from 'react';
import { Building2 } from 'lucide-react';

export default function Publishers() {
    const [publishers, setPublishers] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        fetch('http://localhost:8085/api/publishers', {
            headers: { 'Accept': 'application/ld+json' }
        })
            .then(res => res.json())
            .then(data => {
                setPublishers(data['hydra:member']);
                setLoading(false);
            })
            .catch(err => {
                console.error(err);
                setLoading(false);
            });
    }, []);

    if (loading) return <div className="container" style={{ padding: '2rem' }}>Loading publishers...</div>;

    return (
        <main style={{ padding: '2rem 0' }}>
            <div className="container">
                <h1 style={{ marginBottom: '2rem' }}>Our Publishers</h1>

                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(300px, 1fr))', gap: '1.5rem' }}>
                    {publishers.map(publisher => (
                        <div key={publisher['@id']} className="card">
                            <div style={{ display: 'flex', alignItems: 'center', gap: '1rem', marginBottom: '0.5rem' }}>
                                <div style={{ padding: '0.75rem', borderRadius: '0.5rem', backgroundColor: 'var(--bg-primary)' }}>
                                    <Building2 size={24} color="var(--accent)" />
                                </div>
                                <h3 style={{ margin: 0 }}>{publisher.name}</h3>
                            </div>
                            {publisher.website && (
                                <a href={publisher.website} target="_blank" rel="noopener noreferrer"
                                    style={{ color: 'var(--accent)', textDecoration: 'none', fontSize: '0.9rem', display: 'block', marginTop: '0.5rem' }}>
                                    Visit Website
                                </a>
                            )}
                        </div>
                    ))}
                </div>
            </div>
        </main>
    );
}
