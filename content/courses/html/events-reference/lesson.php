<h2>Understand the topic</h2>
<p>Events report changes and interactions, such as clicks, input, focus, and submission. addEventListener connects a handler without embedding JavaScript in markup. Event bubbling allows a parent to observe descendant events, while event.target identifies where an event originated. preventDefault cancels an allowed default action; it does not stop propagation by itself.</p>
<h2>Worked example</h2>
<pre><code>&lt;label for=&quot;live-name&quot;&gt;Name&lt;/label&gt;&lt;input id=&quot;live-name&quot;&gt;&lt;p id=&quot;live-output&quot; role=&quot;status&quot;&gt;&lt;/p&gt;
&lt;script&gt;
document.querySelector(&quot;#live-name&quot;).addEventListener(&quot;input&quot;, (event) =&gt; {
  document.querySelector(&quot;#live-output&quot;).textContent = &quot;Characters entered: &quot; + event.target.value.length;
});
&lt;/script&gt;</code></pre>
<p>input fires as the value changes. A form submit handler belongs on the form so keyboard submission and button activation follow the same path.</p>
<h2>Practice</h2>
<p>Name an appropriate event for live typing feedback and one for handling a completed form submission.</p>
<details><summary>Show a suggested answer</summary><pre><code>Use input for live value changes and submit on the form for submission.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not handle only a submit button click and ignore forms submitted from the keyboard.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
