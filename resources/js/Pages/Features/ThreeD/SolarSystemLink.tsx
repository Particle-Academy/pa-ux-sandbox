import { Link } from "@inertiajs/react";
import { Button, Card, Heading, Text } from "@particle-academy/react-fancy";

/**
 * The way into /features/3d/solar-system from a Feature page: the 3D Feature,
 * and the AI Feature, where it is the knowledge-graph example.
 */
export function SolarSystemLink({ lede }: { lede: string }) {
    return (
        <section className="feature-section" aria-labelledby="solar-system-link">
            <Card variant="outlined" className="solar-link" data-solar-system-link="">
                <Card.Body className="solar-link__body">
                    <div className="solar-link__orb" aria-hidden />
                    <div className="solar-link__text">
                        <Heading as="h2" size="xl" weight="bold" id="solar-system-link">
                            The solar system, right now
                        </Heading>
                        <Text as="p" size="sm" color="muted">
                            {lede}
                        </Text>
                    </div>
                    <Button as={Link} href="/features/3d/solar-system" color="amber">
                        Explore the solar system
                    </Button>
                </Card.Body>
            </Card>
        </section>
    );
}
