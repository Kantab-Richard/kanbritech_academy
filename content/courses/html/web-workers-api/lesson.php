<h2>Understand the topic</h2>
<p>A dedicated web worker runs JavaScript in a separate execution context so CPU-heavy work can avoid blocking the page. Workers communicate through messages and cannot manipulate the DOM directly. The worker script must be served in an allowed context and origin. Terminate workers when finished and handle errors rather than leaving background work running indefinitely.</p>
<h2>Worked example</h2>
<pre><code>// main.js
const worker = new Worker(&quot;worker.js&quot;);
worker.onmessage = (event) =&gt; {
  document.querySelector(&quot;output&quot;).textContent = event.data;
  worker.terminate();
};
worker.onerror = () =&gt; { worker.terminate(); console.log(&quot;Worker failed.&quot;); };
worker.postMessage(12);

// worker.js, a separate file
self.onmessage = (event) =&gt; self.postMessage(event.data * event.data);</code></pre>
<p>Create two actual files and an output element on your page. The worker calculates 144 and the main thread updates the DOM. This is a multi-file example, not one script to paste unchanged.</p>
<h2>Practice</h2>
<p>Explain which thread should update a paragraph after a worker returns a result.</p>
<details><summary>Show a suggested answer</summary><pre><code>The main page thread updates the DOM in its message handler. A worker has no document object for manipulating page elements.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not combine the two file examples into the same script and expect a worker to be created automatically.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
