import { ShieldCheck } from 'lucide-react';
import type { SVGAttributes } from 'react';
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <ShieldCheck
            {...props}
            fill="none"
            strokeWidth={2.1}
            className={(props.className ?? '') + ' !fill-none'}
        />
    );
}
