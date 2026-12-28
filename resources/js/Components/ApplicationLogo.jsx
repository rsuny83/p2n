import { usePage } from '@inertiajs/react';

export default function ApplicationLogo({ className = '' }) {
    const { brand } = usePage().props;

    return <img src={brand.logoUrl} alt={brand.name} className={className} />;
}
