import React, { useEffect, useState } from 'react';
import { Tag } from 'lucide-react';

export default function Categories() {
    const [categories, setCategories] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        fetch('http://localhost:8085/api/categories', {
            headers: { 'Accept': 'application/ld+json' }
        })
            .then(res => res.json())
            .then(data => {
                setCategories(data['hydra:member']);
                setLoading(false);
            })
            .catch(err => {
                console.error(err);
                setLoading(false);
            });
    }, []);

    if (loading) return <div className="container" style={{ padding: '2rem' }}>Loading categories...</div>;

    return (
        <main style={{ padding: '2rem 0' }}>
            <div className="container">
                <h1 style={{ marginBottom: '2rem' }}>Browse Categories</h1>

                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '1rem' }}>
                    {categories.map(category => (
                        <div key={category['@id']} className="card" style={{
                            display: 'flex',
                            alignItems: 'center',
                            gap: '0.75rem',
                            padding: '1rem 1.5rem',
                            cursor: 'pointer'
                        }}>
                            <Tag size={20} color="var(--accent)" />
                            <span style={{ fontSize: '1.1rem', fontWeight: '500' }}>{category.name}</span>
                        </div>
                    ))}
                </div>
            </div>
        </main>
    );
}
