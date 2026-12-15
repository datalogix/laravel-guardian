import { render, type RenderResult } from "@testing-library/vue";
import { defineComponent, h, type Component } from "vue";

/**
 * Renders the component after the render of Testing Library, which moves the nodes it mounted and so takes the focus
 * away from them, as a visit of Inertia mounts a page in a document already there.
 */
export async function renderOnVisit(
  component: Component,
  props: Record<string, unknown>,
): Promise<RenderResult> {
  const result = render(
    defineComponent({
      props: { visited: Boolean },
      setup: (own) => () => (own.visited ? h(component, props) : null),
    }),
  );

  await result.rerender({ visited: true });

  return result;
}
