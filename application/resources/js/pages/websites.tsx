import InventoryPage from '@/components/inventory-page';
import type { InventoryProps, WebsiteRecord } from '@/types/inventory';

export default function Websites(
    props: InventoryProps<WebsiteRecord> & {
        clients: { id: number; name: string; status: string }[];
    },
) {
    return <InventoryPage {...props} kind="websites" />;
}
Websites.layout = {
    breadcrumbs: [{ title: 'Websites', href: '/modules/websites' }],
};
