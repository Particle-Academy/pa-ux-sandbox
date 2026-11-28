import { Skeleton, Tabs } from "@particle-academy/react-fancy";
import { clientOnly } from "@/lib/clientOnly";
import FancyGraph2DDemo from "../../Packages/fancyGraphDemo";

/**
 * /features/3d — fancy-graph: the kit's dependency map, drawn flat on a 2D canvas or
 * in 3D on a fancy-3d-three Stage. The same demos the component pages run, so
 * the feature page and the docs can never show two different things.
 *
 * The 3D tab is deferred separately: its panel mounts only when picked, and the
 * import with it, so three.js is not fetched for a visitor who stays in 2D.
 */
const Graph3D = clientOnly(() => import("../../Packages/fancyGraph3dDemo"), () => <Skeleton className="h-[440px] w-full rounded-lg" />);

export default function GraphDemo() {
    return (
        <Tabs defaultTab="2d">
            <Tabs.List>
                <Tabs.Tab value="2d">2D canvas</Tabs.Tab>
                <Tabs.Tab value="3d">3D on three.js</Tabs.Tab>
            </Tabs.List>
            <Tabs.Panels>
                <Tabs.Panel value="2d">
                    <div className="pt-3">
                        <FancyGraph2DDemo initialPreset="clustered" />
                    </div>
                </Tabs.Panel>
                <Tabs.Panel value="3d">
                    <div className="pt-3">
                        <Graph3D initialPreset="cosmos" />
                    </div>
                </Tabs.Panel>
            </Tabs.Panels>
        </Tabs>
    );
}
