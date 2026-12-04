<h2>Understand the topic</h2>
<p>Buttons trigger actions. A native button supports focus, keyboard activation, and disabled states without recreating those behaviors in JavaScript. Inside a form, a button defaults to submit, so declare type=&quot;button&quot; for a control that should not send the form. Give every button a clear name describing the action it performs.</p>
<h2>Worked example</h2>
<pre><code>&lt;button type=&quot;button&quot; id=&quot;greet&quot;&gt;Say hello&lt;/button&gt;
&lt;p id=&quot;greeting&quot; role=&quot;status&quot;&gt;&lt;/p&gt;
&lt;script&gt;
document.querySelector(&quot;#greet&quot;).addEventListener(&quot;click&quot;, () =&gt; {
  document.querySelector(&quot;#greeting&quot;).textContent = &quot;Hello, learner!&quot;;
});
&lt;/script&gt;</code></pre>
<p>The event listener updates a status paragraph. textContent inserts text without parsing it as HTML.</p>
<h2>Practice</h2>
<p>Write a button that cannot accidentally submit its containing form.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;button type=&quot;button&quot;&gt;Preview your entry&lt;/button&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use a link with href=&quot;#&quot; as a substitute for an action button. It introduces unnecessary navigation behavior.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
