<h2>Understand the topic</h2>
<p>Server-Sent Events stream updates from a server to the browser using EventSource. This is one-way communication; the client uses ordinary requests for messages back to the server. The endpoint responds with text/event-stream, sends messages separated by blank lines, and keeps the connection available as appropriate. Authentication, disconnects, buffering, and reconnection must be considered.</p>
<h2>Worked example</h2>
<pre><code>// Browser code; /events must be implemented on the server.
const feed = new EventSource(&quot;/events&quot;);
feed.onmessage = (event) =&gt; console.log(&quot;Update:&quot;, event.data);
feed.onerror = () =&gt; console.log(&quot;Stream interrupted; the browser may reconnect.&quot;);
// When the feature is no longer needed:
// feed.close();

// Example server response body:
// data: A new HTML lesson is available.
// followed by a blank line</code></pre>
<p>The example requires a real streaming endpoint. It is not enabled automatically by adding EventSource. Close the connection when leaving the relevant view.</p>
<h2>Practice</h2>
<p>Name the response media type and message boundary required by an SSE endpoint.</p>
<details><summary>Show a suggested answer</summary><pre><code>Content-Type: text/event-stream
Each event ends with a blank line, for example: data: Ready\n\n</code></pre></details>
<h2>Common mistake</h2>
<p>Do not describe SSE as a two-way socket protocol or expect a missing /events route to stream updates.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
