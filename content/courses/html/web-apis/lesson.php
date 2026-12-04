<h2>Understand the topic</h2>
<p>Browser APIs expose capabilities beyond HTML markup: DOM access, network requests, storage, media, and device-related features. JavaScript calls these interfaces, often asynchronously. Feature detection checks whether a capability exists; permission handling checks whether it may be used. A browser can support an API while the current context or user settings prevent its use.</p>
<h2>Worked example</h2>
<pre><code>&lt;button type=&quot;button&quot; id=&quot;feature&quot;&gt;Check browser support&lt;/button&gt;&lt;p id=&quot;support&quot; role=&quot;status&quot;&gt;&lt;/p&gt;
&lt;script&gt;document.querySelector(&quot;#feature&quot;).addEventListener(&quot;click&quot;, () =&gt; { document.querySelector(&quot;#support&quot;).textContent = &quot;Geolocation API available: &quot; + (&quot;geolocation&quot; in navigator); });&lt;/script&gt;</code></pre>
<p>This checks whether the interface is exposed without requesting location. It does not prove that the visitor will grant permission or that a position can be determined.</p>
<h2>Practice</h2>
<p>Write a feature check for Worker.</p>
<details><summary>Show a suggested answer</summary><pre><code>if (&quot;Worker&quot; in window) {
  // The worker interface is available; creation can still fail.
}</code></pre></details>
<h2>Common mistake</h2>
<p>Do not equate feature detection with permission or successful execution. Handle failures as part of the normal workflow.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
