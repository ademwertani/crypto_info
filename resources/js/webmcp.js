// WebMCP: offers the market data to an AI agent running in the browser
// (https://developer.chrome.com/docs/ai/webmcp). Same tools and same answers
// as POST /mcp. Does nothing in browsers without the API.
import tools from '../agents/tools.json';

// Chrome moved the API from navigator to document.
const context = document.modelContext ?? navigator.modelContext;

async function ask(name, input, signal) {
    const response = await fetch('/mcp', {
        method: 'POST',
        signal,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream' },
        body: JSON.stringify({ jsonrpc: '2.0', id: 1, method: 'tools/call', params: { name, arguments: input ?? {} } }),
    });
    const { result, error } = await response.json();
    const text = result?.content[0].text;
    if (!result || result.isError) throw new Error(text ?? error?.message ?? 'The market data is unavailable.');
    return text;
}

if (context?.registerTool) {
    for (const tool of tools) {
        // One tool the browser refuses must not cost the others, nor the page.
        (async () => context.registerTool({ ...tool, execute: (input, options) => ask(tool.name, input, options?.signal) }))()
            .catch(error => console.warn(`WebMCP: ${tool.name} was not registered.`, error));
    }
}
