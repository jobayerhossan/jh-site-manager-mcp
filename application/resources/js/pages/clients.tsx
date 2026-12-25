import InventoryPage from '@/components/inventory-page';
import type { ClientRecord, InventoryProps } from '@/types/inventory';

export default function Clients(props: InventoryProps<ClientRecord>) {
    return <InventoryPage {...props} kind="clients" />;
}
Clients.layout = {
    breadcrumbs: [{ title: 'Clients', href: '/modules/clients' }],
};
